<?php
/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2020, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package        PH7 / App / System / Module / Chat / Controller
 */

namespace PH7;

use PH7\Framework\Mvc\Model\DbConfig;
use PH7\Framework\Parse\SysVar;
use PH7\Framework\Url\Url;

class HomeController extends Controller
{
    private const RETIRED_CHAT_API_URLS = [
        'https://ph7builder.com/addons/chat/?name=%site_name%&url=%site_url%&skin=4',
        'http://addons.hizup.com/chat/?name=%site_name%&url=%site_url%&skin=4',
        'http://chat.mikochat.com/g?s=%site_name%&amp;theme=4'
    ];

    public function index()
    {
        $this->view->page_title = t('Chat');
        $this->view->meta_description = t('Meet and chat with members on %site_name%.');
        $this->view->meta_keywords = t('chat, speed dating, meet singles, dating, free dating, chat room, chat webcam');
        $this->view->h1_title = t('Chat');
        $sChatApi = DbConfig::getSetting('chatApi', '');
        $this->view->chatroom_url = is_string($sChatApi) && self::isChatApiConfigured($sChatApi)
            ? Url::clean((new SysVar())->parse($sChatApi))
            : '';

        $this->output();
    }

    private static function isChatApiConfigured(string $sChatApi): bool
    {
        $sChatApi = trim($sChatApi);

        return $sChatApi !== '' && !in_array($sChatApi, self::RETIRED_CHAT_API_URLS, true);
    }
}
