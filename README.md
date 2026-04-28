# CB Email Sender

Route all WordPress and WooCommerce transactional emails through your Microsoft Exchange account. Includes a full-featured email composer with rich-text editor, CC/BCC, saved templates, and a send history log.

## Features

- **Exchange / SMTP Routing** — Redirect every `wp_mail()` call through a configured Exchange server, replacing the default PHP mail handler
- **Rich-Text Composer** — Write and send ad-hoc emails from inside the WordPress admin using a WYSIWYG editor
- **CC / BCC Support** — Add multiple CC and BCC recipients per email
- **Email Templates** — Save reusable email templates and load them into the composer with one click
- **Send History Log** — View a timestamped log of all sent emails with recipient, subject, and status
- **Settings Panel** — Configure SMTP host, port, authentication credentials, and sender identity from a clean admin UI

## Requirements

- WordPress 6.0+
- PHP 7.4+
- WooCommerce 7.0+
- A Microsoft Exchange or SMTP-compatible mail server

## Installation

1. Upload the `Email-sender` folder to `/wp-content/plugins/`
2. Activate via **Plugins → Installed Plugins**
3. Go to **CB Email Sender → Settings** and enter your Exchange/SMTP credentials

## Configuration

| Setting | Description |
|---------|-------------|
| SMTP Host | Your Exchange server hostname (e.g. `smtp.office365.com`) |
| SMTP Port | Typically `587` for STARTTLS or `465` for SSL |
| Username | Your Exchange email address |
| Password | Your Exchange account password or app password |
| From Name | Display name for outgoing emails |
| From Email | Sender email address |

## Usage

### Sending a One-Off Email
1. Go to **CB Email Sender → Compose**
2. Enter recipient(s), subject, CC/BCC if needed
3. Write your message in the rich-text editor or load a saved template
4. Click **Send**

### Viewing Send History
Go to **CB Email Sender → Log** to see all previously sent emails.

## Structure

```
Email-sender/
├── admin/
│   ├── css/admin.css
│   ├── js/admin.js
│   └── views/
│       ├── view-composer.php
│       ├── view-log.php
│       └── view-settings.php
├── includes/
└── cb-email-sender.php
```

## Author

Domonique Dantu
