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
