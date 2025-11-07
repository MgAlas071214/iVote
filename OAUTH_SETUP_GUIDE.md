# OAuth Setup Guide for OVS (Online Voting System)

This guide will help you set up Google and Facebook OAuth authentication for your OVS application.

## Google OAuth Setup

### Step 1: Create a Google Cloud Project
1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Sign in with your Google account
3. Click "Select a project" at the top
4. Click "New Project"
5. Enter project name: "OVS-OAuth" (or any name you prefer)
6. Click "Create"

### Step 2: Enable Google+ API
1. In the Google Cloud Console, go to "APIs & Services" > "Library"
2. Search for "Google+ API" or "People API"
3. Click on "Google+ API" and click "Enable"
4. Also enable "People API" for better user info access

### Step 3: Create OAuth Credentials
1. Go to "APIs & Services" > "Credentials"
2. Click "+ CREATE CREDENTIALS" > "OAuth client ID"
3. If prompted, configure the OAuth consent screen first:
   - Choose "External" user type
   - Fill in required fields:
     - App name: "OVS - Online Voting System"
     - User support email: Your email
     - Developer contact email: Your email
   - Add scopes: email, profile, openid
   - Save and continue

4. Create OAuth Client ID:
   - Application type: "Web application"
   - Name: "OVS Web Client"
   - Authorized redirect URIs: `http://localhost/OVS/auth/google_callback.php`
   - For production, also add your domain: `https://yourdomain.com/OVS/auth/google_callback.php`

5. Click "Create"
6. Copy the **Client ID** and **Client Secret**

### Step 4: Update Configuration
Open `config/social_auth.php` and update:
```php
define('GOOGLE_CLIENT_ID', 'your-google-client-id-here');
define('GOOGLE_CLIENT_SECRET', 'your-google-client-secret-here');
```

---

## Facebook OAuth Setup

### Step 1: Create Facebook App
1. Go to [Facebook Developers](https://developers.facebook.com/)
2. Sign in with your Facebook account
3. Click "My Apps" > "Create App"
4. Choose "Consumer" app type
5. Fill in app details:
   - App Name: "OVS Online Voting System"
   - App Contact Email: Your email
6. Click "Create App"

### Step 2: Add Facebook Login Product
1. In your app dashboard, click "Add Product"
2. Find "Facebook Login" and click "Set Up"
3. Choose "Web" platform
4. Enter Site URL: `http://localhost/OVS/` (for local development)

### Step 3: Configure Facebook Login Settings
1. Go to "Facebook Login" > "Settings"
2. Add Valid OAuth Redirect URIs:
   - `http://localhost/OVS/auth/facebook_callback.php`
   - For production: `https://yourdomain.com/OVS/auth/facebook_callback.php`
3. Save changes

### Step 4: Get App Credentials
1. Go to "Settings" > "Basic"
2. Copy the **App ID** and **App Secret**
3. Note: You may need to add your phone number to see the App Secret

### Step 5: Update Configuration
Open `config/social_auth.php` and update:
```php
define('FACEBOOK_APP_ID', 'your-facebook-app-id-here');
define('FACEBOOK_APP_SECRET', 'your-facebook-app-secret-here');
```

---

## Important Notes

### For Production Deployment:
1. Update redirect URIs in both Google and Facebook consoles
2. Update the redirect URI constants in `config/social_auth.php`:
   ```php
   define('GOOGLE_REDIRECT_URI', 'https://yourdomain.com/OVS/auth/google_callback.php');
   define('FACEBOOK_REDIRECT_URI', 'https://yourdomain.com/OVS/auth/facebook_callback.php');
   ```

### Security Considerations:
1. Never commit your actual credentials to version control
2. Use environment variables for production
3. Regularly rotate your OAuth secrets
4. Monitor your OAuth app usage in respective consoles

### Testing:
1. After updating credentials, test the authentication flow
2. Check that user data is properly retrieved and stored
3. Verify that existing users can link their social accounts

---

## Troubleshooting

### Common Issues:
1. **"redirect_uri_mismatch"**: Check that redirect URIs match exactly in console and code
2. **"invalid_client"**: Verify Client ID and Secret are correct
3. **"access_denied"**: User cancelled authentication or app not approved
4. **"invalid_request"**: Check that all required parameters are included

### Getting Help:
- Google OAuth: [Google OAuth Documentation](https://developers.google.com/identity/protocols/oauth2)
- Facebook Login: [Facebook Login Documentation](https://developers.facebook.com/docs/facebook-login/)

Once you've completed these steps, your OAuth authentication should work properly!