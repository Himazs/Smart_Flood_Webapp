@echo off
echo Starting Flood Prediction System...
echo.

echo Starting XAMPP Apache...
cd C:\xampp
start apache_start.bat

echo.
echo Starting Python API...
cd C:\xampp\htdocs\samrt-flood
start cmd /k "python app.py"

echo.
echo System started!
echo.
echo Access points:
echo Web Interface: http://localhost/samrt-flood/predict.php
echo API Health:    http://localhost:5000/health
echo Sensor Test:   http://localhost/samrt-flood/sensors/water-level-sensor.php
echo.
pause