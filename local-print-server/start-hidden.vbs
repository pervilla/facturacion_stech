' Ocultar la ventana de la consola
Set WshShell = CreateObject("WScript.Shell")
WshShell.Run "cmd /c php -S localhost:3000 -t ""E:\DESARROLLO\facturacionlte\local-print-server"" index.php", 0, False
