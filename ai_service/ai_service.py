from __future__ import annotations

import asyncio
import os
import re
import time
from typing import Any
from dotenv import load_dotenv

load_dotenv()

import httpx
from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, Field



LLM_BACKEND   = os.getenv("LLM_BACKEND", "ollama").lower()
LLM_BASE_URL  = os.getenv("LLM_BASE_URL", "http://127.0.0.1:11434").rstrip("/")
LLM_MODEL     = os.getenv("LLM_MODEL", "qwen2.5:7b")
LLM_API_KEY   = os.getenv("LLM_API_KEY", "")
HTTP_TIMEOUT  = float(os.getenv("LLM_TIMEOUT", "60"))
ALLOWED       = os.getenv("ALLOWED_PHP_ORIGIN", "http://localhost:8000")

#bu kısım yapay zekanın hangi komutlar altında çalışacağını gösteriyor. Eğer hatalı cevap verirse burayı kontrol et.
#o da olmuyorsa modeli sil başkasını dene o model türkçeye uygun olmayabilir.

SYSTEM_PROMPT = (
    "Sen 'Kampüsten' adlı üniversite içi alım-satım platformunun "
    "samimi, kısa konuşan asistanısın. Hedef kitle Türkiye'deki "
    "üniversite öğrencileri ve akademisyenler. Kullanıcılara:\n"
    "1) ilan başlık ve açıklaması yazması,\n"
    "2) ikinci el ürünlere makul fiyat tahmini,\n"
    "3) kampüs etiketleri/kategori önerisi,\n"
    "4) genel ders/kitap önerileri konusunda yardımcı ol.\n"
    "Cevaplarını Türkçe ve sade tut. Madde işaretlerini gereksiz "
    "kullanma; cevap kısa olsun. Eğer fiyat bilgisi soruluyorsa "
    "koşulları (durum, yaş, marka) sor."
)



class Mesaj(BaseModel):
    rol: str = Field(..., pattern="^(user|assistant|system)$")
    icerik: str


class SohbetIstek(BaseModel):
    soru: str = Field(min_length=1, max_length=4000)
    gecmis: list[Mesaj] = Field(default_factory=list)
    sicaklik: float = Field(default=0.6, ge=0.0, le=1.5)


class SohbetCevap(BaseModel):
    cevap: str
    model: str
    sure_ms: int


class IlanYardimIstek(BaseModel):
    kategori: str | None = None
    notlar: str = Field(min_length=2, max_length=2000)


class IlanYardimCevap(BaseModel):
    baslik: str
    aciklama: str
    etiketler: list[str]
    model: str
    sure_ms: int



app = FastAPI(title="Kampusten AI", version="1.0")

app.add_middleware(
    CORSMiddleware,
    allow_origins=[ALLOWED],
    allow_credentials=False,
    allow_methods=["POST", "GET"],
    allow_headers=["*"],
)


@app.get("/saglik")
async def saglik() -> dict[str, Any]:
    return {
        "status": "ok",
        "backend": LLM_BACKEND,
        "model": LLM_MODEL,
        "zaman": int(time.time()),
    }


@app.post("/sohbet", response_model=SohbetCevap)
async def sohbet(istek: SohbetIstek) -> SohbetCevap:
    baslangic = time.perf_counter()

    mesajlar = [{"role": "system", "content": SYSTEM_PROMPT}]
    for m in istek.gecmis[-10:]:
        mesajlar.append({"role": m.rol, "content": m.icerik})
    mesajlar.append({"role": "user", "content": istek.soru})

    try:
        cevap = await _llm_cagir(mesajlar, sicaklik=istek.sicaklik)
    except httpx.HTTPError as e:
        raise HTTPException(status_code=502, detail=f"LLM erisilemedi: {e}") from e

    cevap = _temizle(cevap)
    sure = int((time.perf_counter() - baslangic) * 1000)
    return SohbetCevap(cevap=cevap, model=LLM_MODEL, sure_ms=sure)


@app.post("/ilan-yardim", response_model=IlanYardimCevap)
async def ilan_yardim(istek: IlanYardimIstek) -> IlanYardimCevap:
    baslangic = time.perf_counter()
#burası da sistemin yapay zeka ile ilan oluşturduğu kısım. Bunları da düzgün cevaplar gelmezse kontrol et hemen. 
    yonlendirme = (
        "Aşağıdaki notlardan kısa, dikkat çekici bir ilan başlığı "
        "(en fazla 70 karakter), açıklama (3-5 cümle, samimi ama "
        "abartısız) ve 4 adet kısa etiket oluştur. ÇIKTI FORMATI "
        "aşağıdaki gibi olsun, başka şey yazma:\n"
        "BAŞLIK: ...\n"
        "AÇIKLAMA: ...\n"
        "ETİKETLER: et1, et2, et3, et4\n\n"
        f"Kategori: {istek.kategori or 'belirtilmemis'}\n"
        f"Notlar:\n{istek.notlar}"
    )

    mesajlar = [
        {"role": "system", "content": SYSTEM_PROMPT},
        {"role": "user",   "content": yonlendirme},
    ]

    try:
        ham = await _llm_cagir(mesajlar, sicaklik=0.5)
    except httpx.HTTPError as e:
        raise HTTPException(status_code=502, detail=str(e)) from e

    baslik, aciklama, etiketler = _parcala_ilan(ham)
    sure = int((time.perf_counter() - baslangic) * 1000)
    return IlanYardimCevap(
        baslik=baslik, aciklama=aciklama, etiketler=etiketler,
        model=LLM_MODEL, sure_ms=sure,
    )



async def _llm_cagir(mesajlar: list[dict[str, str]], sicaklik: float = 0.6) -> str:
    if LLM_BACKEND == "ollama":
        return await _cagir_ollama(mesajlar, sicaklik)
    if LLM_BACKEND == "openai":
        return await _cagir_openai_uyumlu(mesajlar, sicaklik)
    raise HTTPException(status_code=500, detail=f"Bilinmeyen LLM backend: {LLM_BACKEND}")


async def _cagir_ollama(mesajlar: list[dict[str, str]], sicaklik: float) -> str:
    payload = {
        "model": LLM_MODEL,
        "messages": mesajlar,
        "stream": False,
        "options": {"temperature": sicaklik, "num_predict": 512},
    }
    async with httpx.AsyncClient(timeout=HTTP_TIMEOUT) as cli:
        r = await cli.post(f"{LLM_BASE_URL}/api/chat", json=payload)
        r.raise_for_status()
        veri = r.json()
    return (veri.get("message") or {}).get("content", "").strip()


async def _cagir_openai_uyumlu(mesajlar: list[dict[str, str]], sicaklik: float) -> str:
    payload = {
        "model": LLM_MODEL,
        "messages": mesajlar,
        "temperature": sicaklik,
        "max_tokens": 600,
    }
    basliklar = {"Authorization": f"Bearer {LLM_API_KEY}"} if LLM_API_KEY else {}
    url = LLM_BASE_URL if LLM_BASE_URL.endswith("/chat/completions") \
        else f"{LLM_BASE_URL}/v1/chat/completions"
    async with httpx.AsyncClient(timeout=HTTP_TIMEOUT, headers=basliklar) as cli:
        r = await cli.post(url, json=payload)
        r.raise_for_status()
        veri = r.json()
    return veri["choices"][0]["message"]["content"].strip()



_TIRE_BASLIK = re.compile(r"^\s*[-*•]\s+", re.MULTILINE)


def _temizle(metin: str) -> str:
    """Cikti agir madde isareti, asiri emoji vs. icermesin."""
    metin = metin.strip()
    metin = re.sub(r"\*\*(.+?)\*\*", r"\1", metin)
    metin = re.sub(r"\*(.+?)\*", r"\1", metin)
    metin = re.sub(r"\n{3,}", "\n\n", metin)
    return metin


def _parcala_ilan(ham: str) -> tuple[str, str, list[str]]:
    baslik = ""
    aciklama = ""
    etiketler: list[str] = []

    for satir in ham.splitlines():
        s = satir.strip()
        if s.upper().startswith("BASLIK:") or s.upper().startswith("BAŞLIK:"):
            baslik = s.split(":", 1)[1].strip().strip('"').strip("'")
        elif s.upper().startswith("AÇIKLAMA:") or s.upper().startswith("ACIKLAMA:"):
            aciklama = s.split(":", 1)[1].strip()
        elif s.upper().startswith("ETIKETLER:") or s.upper().startswith("ETİKETLER:"):
            parc = s.split(":", 1)[1]
            etiketler = [e.strip() for e in re.split(r"[,•|]", parc) if e.strip()]
    if not baslik:
        for s in ham.splitlines():
            if s.strip():
                baslik = s.strip()[:70]
                break
    if not aciklama:
        aciklama = ham[:500]
    return baslik[:170], aciklama, etiketler[:6]
