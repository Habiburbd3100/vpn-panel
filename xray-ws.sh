#!/bin/bash

echo "Installing XRAY WS..."

apt update -y
apt install curl -y

bash <(curl -Ls https://raw.githubusercontent.com/mhsanaei/3x-ui/master/install.sh)

echo "XRAY WS Installed"
