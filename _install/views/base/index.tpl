{include file="inc/header.tpl"}

<h2>{if !empty($install_access_required)}{$LANG.install_access_token}{else}{$LANG.choose_install_lang}{/if}</h2>

{if !empty($install_access_required)}
    {if empty($install_access_configured)}
        <p>{$LANG.install_access_not_configured}</p>
        <ol class="installer-access-commands">
            <li><code>{if $is_compose}docker compose exec php {/if}php _install/create-install-token.php</code></li>
            <li><code>{if $is_compose}docker compose exec php {/if}chmod 0644 _install/data/caches/install-token.hash</code></li>
        </ol>
    {else}
        <p>{$LANG.install_access_intro}</p>
        {if !empty($install_access_error)}
            <p class="error" role="alert">{$install_access_error|escape}</p>
        {/if}

        <form method="post" action="{$smarty.const.PH7_URL_SLUG_INSTALL}index">
            <input type="hidden" name="action_token" value="{$action_token|escape}" />
            <p>
                <label for="install_access_token">{$LANG.install_access_token}:</label><br />
                <input
                    type="password"
                    name="install_access_token"
                    id="install_access_token"
                    minlength="32"
                    autocomplete="off"
                    required="required"
                />
            </p>
            <p>
                <button type="submit" name="install_access_submit" value="1" class="btn btn-primary btn-lg">
                    {$LANG.next}
                </button>
            </p>
        </form>
    {/if}
{else}
    {$LANG.CMS_desc}
    <nav class="languages" aria-label="{$LANG.choose_install_lang|escape}">
        {foreach $languages as $code => $label}
            <a href="?l={$code|escape}" lang="{$code|escape}"{if $code === $current_lang} aria-current="true"{/if}>{$label|escape}</a>
        {/foreach}
    </nav>

    <p>{$LANG.requirements_desc}</p>
    {if !$is_compose}
        <p>{$LANG.requirements2_desc}</p>
    {/if}

    <a href="{$smarty.const.PH7_URL_SLUG_INSTALL}license" class="btn btn-primary btn-lg">{$LANG.next}</a>
{/if}

{include file="inc/footer.tpl"}
