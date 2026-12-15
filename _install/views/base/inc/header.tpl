<!DOCTYPE html>
<html lang="{$LANG.lang}">
    <head>
        <meta charset="{$LANG.charset}" />
        <meta name="viewport" content="width=device-width,initial-scale=1" />

        <!-- Begin Title and Meta Info -->
        <title>{$LANG.welcome_to_installer} {$software_name} {if !empty($sept_number)}· {$LANG.step} {$sept_number}/{$total_install_steps}{/if}</title>
        <link rel="icon" href="{$smarty.const.PH7_URL_ROOT}favicon.ico" />
        <meta name="robots" content="noindex, nofollow" />
        <!-- pH7Builder installer metadata -->
        <meta name="author" content="{$software_author}" />
        <meta name="copyright" content="{$software_copyright}" />
        <meta name="creator" content="pH7Builder (Pierre-Henry Soria)" />
        <meta name="designer" content="pH7Builder (Pierre-Henry Soria)" />
        <meta name="generator" content="{$software_name} {$software_version}" />
        <!-- End Title and Meta -->
        <!-------- Sheet Css -------->
        <!-- Bootstrap -->
        <link rel="stylesheet" href="{$smarty.const.PH7_URL_ROOT}static/css/bootstrap.css" />
        <!-- pH7Builder CSS -->
        <link rel="stylesheet" media="all" href="{$smarty.const.PH7_URL_INSTALL}themes/{$tpl_name}/css/common.css" />
        <!-------- End Css -------->
    </head>
    <body>
        <main class="installer{if !empty($sept_number) && $sept_number === 6} wide{/if}">
            <header>
                <h1><img src="{$smarty.const.PH7_URL_ROOT}templates/themes/base/img/logo.png" alt="" /> {$software_name}</h1>
                {if !empty($sept_number)}
                    <span>{$LANG.step} {$sept_number}/{$total_install_steps}</span>
                    <progress aria-label="{$LANG.step|escape}" value="{$sept_number}" max="{$total_install_steps}"></progress>
                {/if}
            </header>
            {if !empty($csrf_error)}
                <p class="error" role="alert">{$csrf_error|escape}</p>
            {/if}
