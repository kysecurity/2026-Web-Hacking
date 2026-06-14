#!/bin/bash
echo "Installing socat..."
DEBIAN_FRONTEND=noninteractive apt-get install -y socat
echo "Done: $(which socat)"
