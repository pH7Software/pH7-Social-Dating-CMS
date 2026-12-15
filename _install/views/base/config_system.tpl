{include file="inc/header.tpl"}

<h2>{$LANG.config_system}</h2>

{include file="inc/errors.tpl"}

<form method="post" action="{$smarty.const.PH7_URL_SLUG_INSTALL}config_system">
    <input type="hidden" name="action_token" value="{$action_token|escape}" />
    <fieldset>
        {if $compose_database !== ''}
            <p class="notice">Docker Compose &middot; {$LANG.db_name} <strong>{$compose_database|escape}</strong></p>
        {else}
            <p>
                <span class="mandatory">*</span> <label for="db_hostname">{$LANG.db_hostname}:</label><br />
                <span class="small">{$LANG.desc_db_hostname}</span><br />
                <input type="text" name="db_hostname" id="db_hostname" value="{$smarty.session.db.hostname|escape}" required="required" />
            </p>

            <p>
                <span class="mandatory">*</span> <label for="db_username">{$LANG.db_username}:</label><br />
                <input type="text" name="db_username" id="db_username" value="{$smarty.session.db.username|escape}" required="required" />
            </p>

            <p>
                <span class="mandatory">*</span> <label for="db_password">{$LANG.db_password}:</label><br />
                <input type="password" id="db_password" name="db_password" autocomplete="off" required="required" />
            </p>

            <p>
                <span class="mandatory">*</span> <label for="db_name">{$LANG.db_name}:</label><br />
                <input type="text" name="db_name" id="db_name" value="{$smarty.session.db.name|escape}" required="required" />
            </p>

            <p>
                <span class="mandatory">*</span> <label for="db_prefix">{$LANG.db_prefix}:</label><br />
                <span class="small">{$LANG.desc_db_prefix}</span><br />
                <input type="text" name="db_prefix" id="db_prefix" pattern="[\w_]+" value="{$smarty.session.db.prefix|escape}" required="required" />
            </p>

            <p>
                <span class="mandatory">*</span> <label for="db_charset">{$LANG.db_encoding}:</label><br />
                <span class="small">{$LANG.desc_db_encoding}</span><br />
                <input type="text" name="db_charset" id="db_charset" value="{$smarty.session.db.charset|escape}" readonly="readonly" required="required" />
            </p>

            <p>
                <span class="mandatory">*</span> <label for="db_port">{$LANG.db_port}:</label><br />
                <span class="small">{$LANG.desc_db_port}</span><br />
                <input type="number" name="db_port" id="db_port" min="1" max="65535" inputmode="numeric" value="{$smarty.session.db.port|escape}" required="required" />
            </p>
        {/if}

        <p>
            <span class="mandatory">*</span> <label for="bug_report_email">{$LANG.bug_report_email}:</label><br />
            <input type="email" maxlength="119" name="bug_report_email" id="bug_report_email" value="{$smarty.session.val.bug_report_email|escape}" placeholder="{$LANG.bug_report_email_placeholder}" required="required" />
        </p>

        <p>
            <label for="ffmpeg_path">{$LANG.ffmpeg_path}:</label><br />
            <span class="small">{$LANG.ffmpeg_optional}</span><br />
            <input type="text" name="ffmpeg_path" id="ffmpeg_path" value="{$smarty.session.val.ffmpeg_path|escape}" />
        </p>

        <p>
            <button type="submit" name="config_system_submit" value="1" class="btn btn-primary btn-lg">{$LANG.next}</button>
        </p>
    </fieldset>
</form>

{include file="inc/footer.tpl"}
