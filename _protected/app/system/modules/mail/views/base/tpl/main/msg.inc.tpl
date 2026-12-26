{if empty($msg)}
  <p class="center bold">
    {lang 'That message was not found.'}
  </p>
{else}
  {if empty($studio_sample)}
    {* Set Variables *}
    {{ $is_outbox = ($mailbox_type === MailModel::OUTBOX) }}
    {{ $correspondent_id = (int)($is_outbox ? $msg->recipient : $msg->sender) }}
    {{ $username_sender = ($correspondent_id === PH7_ADMIN_ID) ? PH7_ADMIN_USERNAME : escape($msg->username ?? '') }}
    {{ $firstName_sender = ($correspondent_id === PH7_ADMIN_ID) ? PH7_ADMIN_USERNAME : escape($msg->firstName ?? '') }}
    {{ $can_reply = ($correspondent_id > PH7_GHOST_ID && !empty($msg->username) && $msg->username !== PH7_ADMIN_USERNAME && (int)$msg->sender !== (int)$msg->recipient) }}
    {{ $subject = escape(Framework\Security\Ban\Ban::filterWord($msg->title)) }}
    {{ $message = Framework\Parse\Emoticon::init(Framework\Security\Ban\Ban::filterWord(escape($msg->message))) }}
    {{ $is_trash = ($mailbox_type === MailModel::TRASH) }}
    {{ $is_delete = ($is_outbox || $is_trash) }}
    {{ $set_to = ($is_delete) ? 'setdelete' : 'settrash' }}
    {{ $label_txt = ($is_delete) ? t('Delete') : t('Trash') }}
  {/if}

  <div class="center">
    <dl>
      <dt>{if $is_outbox}{lang 'Recipient:'}{else}{lang 'Author:'}{/if}</dt>
      <dd>
        {if !empty($studio_sample)}
          {sample_name}
        {else}
          {{ $avatarDesign->get($username_sender, $firstName_sender, null, 32) }}
        {/if}
      </dd>
      <dt>{lang 'Subject:'}</dt>
      <dd>{subject}</dd>
      <dt>{lang 'Message:'}</dt>
      <dd>{message}</dd>
      <dt>{lang 'When:'}</dt>
      <dd>{% Framework\Date\Various::textTimeStamp($msg->sendDate) %}</dd>
    </dl>

    {if empty($studio_sample)}
      <div>{if $can_reply}<a href="{{ $design->url('mail','main','compose',"$username_sender,$subject") }}">{lang 'Reply'}</a> |{/if} {{ LinkCoreForm::display($label_txt, 'mail', 'main', $set_to, array('id'=>$msg->messageId)) }}
      {if $is_trash} | {{ LinkCoreForm::display(t('Move to Inbox'), 'mail', 'main', 'setrestore', array('id'=>$msg->messageId)) }}{/if}
      {if (int)$msg->recipient === (int)$member_id AND (int)$msg->sender > PH7_GHOST_ID AND (int)$msg->sender !== (int)$member_id AND !$is_outbox}
        | <a href="{{ $design->url('report', 'main', 'message', (int)$msg->messageId) }}">{lang 'Report message'}</a>
      {/if}
      </div>
    {/if}
  </div>
{/if}
