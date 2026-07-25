Set WshShell = CreateObject("WScript.Shell")

' 1. Mo trinh duyet truy cap ung dung
WshShell.Run "cmd /c start http://127.0.0.1:8000", 0, False

' 2. Chay PHP Server ngam (Khong hien cua so đen CMD)
WshShell.Run "cmd /c php -S 127.0.0.1:8000 || C:\xampp\php\php.exe -S 127.0.0.1:8000", 0, False
