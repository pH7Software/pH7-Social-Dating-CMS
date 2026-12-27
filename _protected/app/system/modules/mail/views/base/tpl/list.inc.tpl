{if empty($error)}
    <div class="middle">
        <form method="post" action="{{ $design->url('mail','main','inbox') }}">
            {{ $designSecurity->inputToken('mail_action') }}

            {* Set Variables *}
            {{ $is_admin = ($is_admin_auth && !$is_user_auth) }}
            {{ $ctrl = ($is_admin) ? 'admin' : 'main' }}

            {if $is_admin}<div class="divShow">{/if}

            {each $msg in $msgs}
                {* Set Variables *}
                {{ $is_outbox = ($mailbox_type === MailModel::OUTBOX) }}
                {{ $correspondent_id = (int)($is_outbox ? $msg->recipient : $msg->sender) }}
                {{ $username_sender = ($correspondent_id === PH7_ADMIN_ID) ? PH7_ADMIN_USERNAME : ($msg->username ?? '') }}
                {{ $firstName_sender = ($correspondent_id === PH7_ADMIN_ID) ? PH7_ADMIN_USERNAME : ($msg->firstName ?? '') }}
                {{ $can_reply = ($correspondent_id > PH7_GHOST_ID && !empty($msg->username) && $msg->username !== PH7_ADMIN_USERNAME && (int)$msg->sender !== (int)$msg->recipient) }}
                {{ $subject = mb_substr(html_entity_decode(escape(Framework\Security\Ban\Ban::filterWord($msg->title, false), true), ENT_QUOTES | ENT_HTML5, PH7_ENCODING), 0, 30, PH7_ENCODING) }}
                {{ $subject_html = escape($subject) }}
                {{ $message = escape(Framework\Security\Ban\Ban::filterWord($msg->message), true) }}
                {{ $message_preview = escape(mb_substr(html_entity_decode($message, ENT_QUOTES | ENT_HTML5, PH7_ENCODING), 0, 50, PH7_ENCODING)) }}
                {{ $is_trash = ($mailbox_type === MailModel::TRASH && !$is_admin) }}
                {{ $slug_url = ($is_trash ? 'trash' : ($is_outbox ? 'outbox' : 'inbox')) }}
                {{ $is_delete = ($is_outbox || $is_trash || $is_admin) }}
                {{ $move_to = ($is_delete) ? 'delete' : 'trash' }}
                {{ $label_txt = ($is_delete) ? t('Delete') : t('Trash') }}

                <div class="msg_content" id="mail_{% $msg->messageId %}">
                    <div class="left">
                        <input type="checkbox" name="action[]" value="{% $msg->messageId %}" aria-label="{lang 'Select message'}: {subject_html}" />
                    </div>

                    <div class="user">{{ $avatarDesign->get($username_sender, $firstName_sender, null, 32) }}</div>

                    {if $is_admin}
                        <div class="content" title="{lang 'See more'}"><a href="#divShow_{% $msg->messageId %}">
                    {else}
                        <a class="content" title="{lang 'See more'}" href="{{ $design->url('mail','main',$slug_url,$msg->messageId) }}">
                    {/if}

                    <div class="correspondent">
                        {% escape($username_sender) %}
                        {if $msg->status == MailModel::UNREAD_STATUS}
                            <span class="label label-primary">{lang 'New'}</span>
                        {/if}
                    </div>
                    <div class="subject">{subject_html}</div>
                    <div class="message">{message_preview}</div>

                    </a>
                    {if $is_admin}</div>{/if}
                    <div class="date italic small">{% Framework\Date\Various::textTimeStamp($msg->sendDate) %}</div>

                    {if $is_admin}
                        {*  Hide the message *}
                        <div class="hidden center" id="divShow_{% $msg->messageId %}">{message}</div>
                    {/if}

                    <div class="action">
                        {if $can_reply}<a href="{{ $design->url('mail','main','compose',"$username_sender,$subject") }}">{lang 'Reply'}</a>{/if}
                        <button class="btn btn-link" type="submit" name="id" value="{% $msg->messageId %}" formaction="{{ $design->url('mail',$ctrl,'set'.$move_to) }}" aria-label="{label_txt}: {subject_html}">{label_txt}</button>
                        {if $is_trash}
                            <button class="btn btn-link" type="submit" name="id" value="{% $msg->messageId %}" formaction="{{ $design->url('mail',$ctrl,'setrestore') }}" aria-label="{lang 'Restore'}: {subject_html}">{lang 'Restore'}</button>
                        {/if}
                    </div>
                </div>
            {/each}

            {if $is_admin}
                </div>
            {/if}

            <p>
                <input type="checkbox" name="all_action" aria-label="{lang 'Select all messages'}" />
                <button
                    class="btn btn-default btn-md"
                    type="submit"
                    onclick="return checkChecked()"
                    formaction="{{ $design->url('mail',$ctrl,'set'.$move_to.'all') }}"
                    >{label_txt}
                </button>
                {if $is_trash}
                    | <button class="btn btn-default btn-md" type="submit" onclick="return checkChecked(false)" formaction="{{ $design->url('mail',$ctrl,'setrestoreall') }}">{lang 'Move to Inbox'}</button>
                {/if}
            </p>
        </form>
    </div>
    {main_include 'page_nav.inc.tpl'}
{else}
    <p class="center bold">{error}</p>
{/if}
