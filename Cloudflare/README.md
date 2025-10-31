# Cloudflare Tunnel Setup for Jobkash

This directory contains all the necessary files to set up Cloudflare tunneling for your Jobkash project, allowing you to host it locally while making it accessible via your jobkash.com domain.

## 🚀 Quick Start

### 1. Setup XAMPP Virtual Host

Run the setup script:

```bash
setup-xampp-vhost.bat
```

### 2. Start Cloudflare Tunnel

```bash
start-tunnel.bat
```

### 3. Check Status

```bash
quick-status.bat
```

## 📁 Files Overview

### Essential Files

- `cloudflared.exe` - Cloudflare tunnel binary
- `config.yml` - Tunnel configuration
- `jobkash-tunnel.json` - Tunnel credentials (created after setup)
- `jobkash-vhost.conf` - Apache virtual host configuration

### Setup Scripts

- `setup-xampp-vhost.bat` - Configures Apache virtual host
- `setup-tunnel.bat` - Creates tunnel and guides through setup
- `install-cloudflared.bat` - Downloads and installs cloudflared

### Management Scripts

- `start-tunnel.bat` - Starts the tunnel
- `stop-tunnel.bat` - Stops the tunnel
- `quick-status.bat` - Comprehensive status check
- `check-status.bat` - Basic status check

### Documentation

- `README.md` - This file
- `dns-manual-setup.md` - DNS configuration guide

## ⚙️ Configuration Details

### Tunnel Configuration (config.yml)

- **Tunnel Name**: jobkash-tunnel
- **Domain**: jobkash.com and www.jobkash.com
- **Local Service**: http://localhost:80 (XAMPP Apache)
- **Fallback**: 404 page for unmatched requests

### Port Configuration

The tunnel is configured to forward traffic from your domain to `localhost:80`. Make sure:

1. XAMPP Apache is running on port 80
2. Your Jobkash project is accessible at `http://localhost/jobkash/`

## 🔧 Troubleshooting

### Quick Status Check

Run `quick-status.bat` for a comprehensive status report.

### Common Issues

1. **Port 80 not accessible**

   - Ensure XAMPP Apache is running
   - Check if another service is using port 80
   - Run as Administrator if needed

2. **Tunnel not connecting**

   - Verify your Cloudflare account has Zero Trust enabled
   - Check tunnel credentials file exists
   - Ensure DNS records are properly configured

3. **Domain not resolving**
   - Wait for DNS propagation (up to 24 hours)
   - Check DNS records in Cloudflare dashboard
   - Verify tunnel is running and connected

### Logs

Check the console output when running the tunnel for connection status and errors.

## 🔒 Security Notes

- The tunnel creates a secure connection between Cloudflare and your local server
- No need to open ports on your router
- All traffic goes through Cloudflare's network
- SSL/TLS is handled automatically by Cloudflare

## 📞 Support

If you encounter issues:

1. Run `quick-status.bat` for diagnostics
2. Check the troubleshooting section above
3. Verify XAMPP is running correctly
4. Ensure your Cloudflare account has Zero Trust access
5. Check Cloudflare dashboard for tunnel status
