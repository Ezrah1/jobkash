# Manual DNS Setup (Recommended)

Since the CSV import had issues, here's the **manual method** which is more reliable:

## Step-by-Step Instructions

### 1. Go to Cloudflare Dashboard

- Visit [dash.cloudflare.com](https://dash.cloudflare.com)
- Select your `jobkash.com` domain
- Go to **DNS > Records**

### 2. Update Existing Records

**For jobkash.com:**

1. Find the A record with Name: `jobkash.com`
2. Click **Edit** (pencil icon)
3. Change these values:
   - **Type**: `A` → `CNAME`
   - **Content**: `91.195.240.45` → `4232a182-c15b-47b4-a940-9817a705075d.cfargotunnel.com`
   - **Proxy status**: Keep `Proxied` (orange cloud)
4. Click **Save**

**For www:**

1. Find the A record with Name: `www`
2. Click **Edit** (pencil icon)
3. Change these values:
   - **Type**: `A` → `CNAME`
   - **Content**: `91.195.240.45` → `4232a182-c15b-47b4-a940-9817a705075d.cfargotunnel.com`
   - **Proxy status**: Keep `Proxied` (orange cloud)
4. Click **Save**

### 3. Delete Conflicting Records

- Find and **Delete** the A record with Name: `*` (wildcard)
- Keep all other NS records as they are

### 4. Verify Changes

After updating, your DNS should show:

- `jobkash.com` → CNAME → `4232a182-c15b-47b4-a940-9817a705075d.cfargotunnel.com` (Proxied)
- `www` → CNAME → `4232a182-c15b-47b4-a940-9817a705075d.cfargotunnel.com` (Proxied)

## Expected Result

- Wait 5-15 minutes for DNS propagation
- Visit `https://jobkash.com` - should show your Jobkash project
- Visit `https://www.jobkash.com` - should show your Jobkash project

## Troubleshooting

If it doesn't work:

1. Check tunnel is running: Run `check-status.bat`
2. Verify DNS propagation: [whatsmydns.net](https://whatsmydns.net)
3. Check Cloudflare dashboard shows tunnel as "Connected"
