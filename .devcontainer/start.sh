#!/usr/bin/env bash
# Avvia il sito a ogni accensione del Codespace e rende pubblica la porta 8000,
# così si apre anche dal telefono.
nohup php artisan serve --host=0.0.0.0 --port=8000 > storage/logs/serve.log 2>&1 &

if [ -n "$CODESPACE_NAME" ] && command -v gh > /dev/null; then
  (sleep 5 && gh codespace ports visibility 8000:public -c "$CODESPACE_NAME" > /dev/null 2>&1) &
fi
