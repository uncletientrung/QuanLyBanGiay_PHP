@echo off
rem Bat khi muon quet QR bang dien thoai. Giu cua so nay mo trong luc test.
rem Web tu lay dia chi tunnel qua cong 20241, khong can copy di dau.
rem --url co y tro vao cong khong dung: duong dan that nam trong tunnel.yml.
rem Neu tunnel.yml khong duoc ap dung thi tunnel loi, chu khong lo ca localhost.
cloudflared tunnel --config "%~dp0tunnel.yml" --metrics 127.0.0.1:20241 --url http://localhost:9
pause
