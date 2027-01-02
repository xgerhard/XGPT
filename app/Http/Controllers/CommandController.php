<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use App\Services\XGPT;
use App\Services\Bots\BotRequest;

class CommandController extends Controller
{
    // Without a question, kept light since it can be the first thing a viewer sees from the bot
    public const NO_QUESTION_REPLIES = [
        'How can I help you today?',
        "Hey, what's up? Ask me something!",
        "Bleep bloop, I'm here. What do you need?",
        "I'm listening. Go ahead, ask away.",
        "Ready when you are. What's the question?",
        'Beep. Awaiting input. Try asking me something!',
        "Didn't catch a question there, try again?",
        'Give me something to work with! Ask me anything.',
        'Booting up... now ask me something.',
        'You rang? What can I do for you?',
        '*robot noises* Go on, ask your question.',
        "I've got answers, you've got to ask a question first.",
        "Say the word and I'll do my best to help.",
        "Still here, still listening. What's on your mind?",
    ];

    // Nightbot sends this as the question when a timer uses $(querystring), on every run of the timer
    public const TIMER_ERROR = '[variable not permitted in timers]';
    public const TIMER_ERROR_REPLY = "Error: Nightbot doesn't allow the querystring variable in timers.";

    /**
     * A length instruction some channels still append to the query in their command, like "answer in 150
     * characters or less" (also the "150% 20characters" form a doubled "%%20" decodes to) or "keep all
     * replies under 150 characters". It conflicts with the length rule XGPT sends itself.
     */
    private const LENGTH_INSTRUCTION = '/\s*(?:answer\s+in\s+\d+\s*%?\s*(?:20)?char(?:acter)?s?\s+or\s+(?:less?|fewer)'
        .'|keep\s+(?:all\s+)?(?:replies|answers|responses)\s+under\s+\d+\s*char(?:acter)?s?)\s*[.!]?\s*$/i';

    public function run(Request $request, BotRequest $bot)
    {
        try {
            $xgpt = new XGPT($bot);
            $query = trim(mb_substr(preg_replace(self::LENGTH_INSTRUCTION, '', (string) $request->get('q', '')), 0, 500));

            if ($query == '') {
                return $xgpt->mention(Arr::random(self::NO_QUESTION_REPLIES));
            }

            if (strcasecmp($query, self::TIMER_ERROR) === 0) {
                return self::TIMER_ERROR_REPLY;
            }

            $messageParts = explode(' ', $query);
            if (str_starts_with($messageParts[0], '#') && strlen($messageParts[0]) == 4) {
                $xgpt->continueConversation(substr($messageParts[0], 1));
                unset($messageParts[0]);
            } elseif ($messageParts[0] == '+') {
                $xgpt->continueLastConversation();
                unset($messageParts[0]);
            }

            if (count($messageParts) == 0) {
                return $xgpt->mention(Arr::random(self::NO_QUESTION_REPLIES));
            }

            $message = implode(' ', $messageParts);

            if (!$this->hasTextContent($message)) {
                return ' ';
            }

            return $xgpt->reply($message);
        } catch (\App\Exceptions\RateLimitException $e) {
            return 'XGPT ran out of budget for this month. Help keep it running: https://xgpt.gerhard.dev/pricing';
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::warning($e->getMessage());
            return 'Error: The AI took too long to respond. Please try again in a bit.';
        } catch (\Throwable $e) {
            report($e);
            return 'Error: Unexpected error occurred, please try again in a bit.';
        }
    }

    private function hasTextContent($text)
    {
        $text = trim(preg_replace('/\s+/', '', $text));
        $text = preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}\x{FE0E}\x{FE0F}\x{200D}\s]+/u', '', $text);
        return $text !== '';
    }
}
