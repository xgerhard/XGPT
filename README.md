# XGPT

An AI chatbot for your stream chat. Viewers ask a question, the bot answers right in chat.

Works with Nightbot and Fossabot, on Twitch, Kick and YouTube. Free, powered by OpenAI.

**[Website](https://xgpt.gerhard.dev)** · **[Install](https://xgpt.gerhard.dev/install)** · **[Settings](https://xgpt.gerhard.dev/settings)** · **[Sponsor](https://github.com/sponsors/xgerhard)**

```
viewer: !ai Tell me about the origin of Twitch
Bot:    @viewer Twitch began in 2007 as Justin.tv, a live-streaming site founded by Justin Kan and Emmett Shear.
```

## Add it to your chat

Paste the command for your bot in your chat, and you're done.

**Nightbot**

```
!commands add !ai -cd=5 $(urlfetch https://xgpt.gerhard.dev/api/command?q=$(querystring))
```

**Fossabot**

```
!addcmd -u 5 ai $(customapi https://xgpt.gerhard.dev/api/command?q=$(querystring))
```

## Usage

| Command | What it does |
| --- | --- |
| `!ai <question>` | Starts a new conversation |
| `!ai + <question>` | Continues your own last conversation |
| `!ai #abc <question>` | Continues the conversation with that code, also someone else's |

Codes like `#abc` show up after each answer when **Conversation ID** is on in the settings. Conversations expire after 2 hours without new messages.

## Settings

[Sign in](https://xgpt.gerhard.dev/login) with Nightbot, Twitch or Kick to change these for your channel:

- **AI instructions**: a personality, a language, or info about your stream
- **Mention user**: start each answer with the viewer's name
- **Conversation ID**: end each answer with a code, so anyone can continue that conversation
- **Sponsor heart**: show a ❤️ in front of your name when you're a sponsor

## Support XGPT

XGPT is free for every channel, but every answer is a paid request to OpenAI. [Sponsors](https://github.com/sponsors/xgerhard) keep it running, see [Pricing](https://xgpt.gerhard.dev/pricing) for how that works.

## Development

Built with [Laravel](https://laravel.com). You need PHP 8.4.1 or higher, Composer, a MySQL database and an [OpenAI API key](https://platform.openai.com/api-keys).

```bash
git clone https://github.com/xgerhard/XGPT.git
cd XGPT
composer install
cp .env.example .env
php artisan key:generate
```

Fill in `.env`:

| Variable | Needed for |
| --- | --- |
| `DB_*` | The database |
| `OPENAI_API_KEY` | Answering questions |
| `NIGHTBOT_*`, `TWITCH_*`, `KICK_*` | Signing in, only for the platforms you use. The callback URL is `<APP_URL>/login/<platform>/callback` |
| `CLOUDFLARE_SECRET` | Optional, only when the site runs behind Cloudflare |
| `SENTRY_LARAVEL_DSN` | Optional, sends errors to [Sentry](https://sentry.io) |

Then create the tables and start the server:

```bash
php artisan migrate
php artisan serve
```

With `APP_DEBUG=true` you can try the command in your browser, without a bot: <http://localhost:8000/api/command?q=hello>

> [!WARNING]
> Set `APP_DEBUG=false` in production. With debug on, anyone can use the command, and your OpenAI key pays for it.

In production, the [Laravel scheduler](https://laravel.com/docs/scheduling#running-the-scheduler) has to run to clean up expired conversations.

Run the tests with:

```bash
composer test
```

## Contributing

Found a bug or have an idea? Open an [issue](https://github.com/xgerhard/XGPT/issues) or a pull request.
