import os

REPLACEMENTS = {
    "'E-posta veya şifre hatalı.'": "'E-posta veya şifre hatalı.'",
    "'Mevcut şifre hatalı.'": "'Mevcut şifre hatalı.'",
    "'Soru boş olamaz.'": "'Soru boş olamaz.'",
    "'AI servisi hata döndü.'": "'AI servisi hata döndü.'",
    "'Şikayet sebebi gereklidir.'": "'Şikayet sebebi gereklidir.'",
    "'Kendi admin yetkinizi kaldıramazsınız.'": "'Kendi admin yetkinizi kaldıramazsınız.'",
    "'Kategori adı zorunlu.'": "'Kategori adı zorunlu.'",
    "'Mesaj içeriği boş olamaz.'": "'Mesaj içeriği boş olamaz.'",
    "'Telefon geçersiz.'": "'Telefon geçersiz.'",
    "'Telefon numarası geçersiz.'": "'Telefon numarası geçersiz.'",
    "'Tüm alanlar zorunlu.'": "'Tüm alanlar zorunlu.'",
    "'Yeni şifre en az 8 karakter olmalıdır.'": "'Yeni şifre en az 8 karakter olmalıdır.'",
    "'Yeni şifreler eşleşmiyor.'": "'Yeni şifreler eşleşmiyor.'",
    "'Şifre güncellendi.'": "'Şifre güncellendi.'",
    "'Şifre en az 8 karakter olmalıdır.'": "'Şifre en az 8 karakter olmalıdır.'",
    "'Şifreniz hem harf hem rakam içermelidir.'": "'Şifreniz hem harf hem rakam içermelidir.'",
    "'Şifreler eşleşmiyor.'": "'Şifreler eşleşmiyor.'",
    "'Kayıt sırasında bir hata oluştu.'": "'Kayıt sırasında bir hata oluştu.'",
    "'E-posta ve şifre zorunlu.'": "'E-posta ve şifre zorunlu.'",
    "'Bu e-posta adresi zaten kayıtlı.'": "'Bu e-posta adresi zaten kayıtlı.'",
}

def process_file(filepath):
    try:
        with open(filepath, 'r', encoding='utf-8') as f:
            content = f.read()
    except UnicodeDecodeError:
        return False
        
    original = content
    for old_str, new_str in REPLACEMENTS.items():
        content = content.replace(old_str, new_str)
        
    if original != content:
        with open(filepath, 'w', encoding='utf-8') as f:
            f.write(content)
        return True
    return False

def main():
    base_dir = '/Applications/XAMPP/xamppfiles/htdocs/internet-tabanl-proje-main'
    modified_count = 0
    for root, dirs, files in os.walk(base_dir):
        if '.venv' in root or '.git' in root:
            continue
        for file in files:
            if file.endswith('.php') or file.endswith('.js') or file.endswith('.py'):
                filepath = os.path.join(root, file)
                if process_file(filepath):
                    print(f"Modified: {filepath}")
                    modified_count += 1
                    
    print(f"Total files modified: {modified_count}")

if __name__ == '__main__':
    main()
