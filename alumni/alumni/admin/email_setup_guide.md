# Email Service Configuration Guide

This guide will help you configure email services for the UNREConnect Alumni System.

## Quick Start Options

### 1. Gmail (Recommended for Testing)

**Pros:** Free, reliable, easy to set up
**Cons:** Limited to 500 emails/day for free accounts

**Setup Steps:**
1. Enable 2-Factor Authentication on your Gmail account
2. Generate an App Password:
   - Go to Google Account settings
   - Security → 2-Step Verification → App passwords
   - Generate password for "Mail"
3. Use your Gmail address and the generated App Password
4. Set From Email to your Gmail address

**Configuration:**
- Provider: Gmail
- Username: your.email@gmail.com
- App Password: [generated app password]
- From Email: your.email@gmail.com

### 2. SendGrid (Recommended for Production)

**Pros:** Professional, high deliverability, 100 emails/day free
**Cons:** Requires account setup

**Setup Steps:**
1. Create account at [sendgrid.com](https://sendgrid.com)
2. Verify your sender email address
3. Get your API key from Settings → API Keys
4. Use your verified email as From Email

**Configuration:**
- Provider: SendGrid
- API Key: [your api key]
- From Email: [your verified email]

### 3. Custom SMTP Server

**Pros:** Full control, can use hosting provider's SMTP
**Cons:** Requires technical knowledge

**Setup Steps:**
1. Get SMTP details from your hosting provider
2. Common settings:
   - Host: smtp.yourhost.com
   - Port: 587 (TLS) or 465 (SSL)
   - Username: your email
   - Password: your email password

### 4. Mailgun

**Pros:** Professional, high deliverability, 5,000 emails/month free
**Cons:** Requires domain verification

**Setup Steps:**
1. Create account at [mailgun.com](https://mailgun.com)
2. Add and verify your domain
3. Get your API key
4. Use your domain email as From Email

## Configuration Steps

1. **Access Email Configuration:**
   - Go to Admin Panel → Email Config
   - Or navigate to: `/admin/configure_email.php`

2. **Select Provider:**
   - Choose your preferred email service
   - Fill in the required fields

3. **Test Configuration:**
   - Click "Test Configuration" button
   - Check if test email is received

4. **Save Configuration:**
   - Click "Save Configuration"
   - System will use new settings immediately

## Troubleshooting

### Common Issues

**"Connection failed" errors:**
- Check host and port settings
- Verify firewall settings
- Try different encryption (TLS vs SSL)

**Authentication failed:**
- Verify username/password
- For Gmail: Use App Password, not regular password
- Check if account has 2FA enabled

**Emails not sending:**
- Check email status page
- Verify From Email is correct
- Check spam/junk folders

### Testing

1. **Test Configuration:**
   - Use the "Test Configuration" button
   - Check admin email for test message

2. **Test with Real User:**
   - Approve a test alumni account
   - Check if verification email is sent

3. **Monitor Logs:**
   - Check error logs for email issues
   - Use email status page for current status

## Security Notes

- **Never share API keys or passwords**
- **Use App Passwords for Gmail (not regular passwords)**
- **Keep configuration files secure**
- **Regularly rotate API keys**

## Support

If you encounter issues:

1. Check the Email Status page
2. Review error logs
3. Test configuration step by step
4. Verify provider settings with service documentation

## Fallback System

The system includes a fallback mechanism:
- If configured email service fails, falls back to basic mail() function
- If mail() fails, system continues to work (manual notification required)
- All failures are logged for troubleshooting

## Next Steps

After configuring email:

1. Test with a sample alumni account
2. Monitor email delivery rates
3. Set up email templates if needed
4. Configure email preferences for users
