{if !$oModule->showAvailableMods(Module::UNINSTALL)}
    <h2 class="underline">{lang 'No 3rd-party modules available in your %software_name% repository'}</h2>
{else}
    <h2 class="underline">{lang 'Module(s) installed on your website:'}</h2><br />

    <p class="text-warning">{lang 'Uninstalling can erase saved data. Back up your files and database first.'}</p>

    <form method="post">
        {{ $designSecurity->inputToken('module_action') }}

        {each $sFolder in $oModule->showAvailableMods(Module::UNINSTALL)}
            {{ $sModsDirModFolder = $sFolder }}

            {if $oModule->checkModFolder(Module::UNINSTALL, $sModsDirModFolder)}
                {{ $oModule->readConfig(Module::UNINSTALL, $sModsDirModFolder) }}

                <p class="underline italic"><a href="{% $config->values['module.information']['website'] %}" title="{lang 'Website of module'}">{% $config->values['module.information']['name'] %}</a> {lang 'version'} {% $config->values['module.information']['version'] %} {lang 'by'} <a href="mailto:{% $config->values['module.information']['email'] %}" title="{lang 'Contact Author'}">{% $config->values['module.information']['author'] %}</a></p>
                {if $oModule->isDestinationOccupied(Module::UNINSTALL, $sModsDirModFolder)}
                    <p class="alert alert-warning"><strong>{% $sModsDirModFolder %}</strong><br />{lang 'Keep the installed copy. Move the extra folder out of _repository/module/ before continuing.'}</p>
                {else}
                    <button type="submit" class="btn btn-default btn-md" name="submit_mod_uninstall" value="{% $sModsDirModFolder %}" onclick="return confirm('{lang 'Are you sure you want to uninstall this module?'}');">{lang 'Uninstall'} {% $config->values['module.information']['name'] %}</button><br />
                {/if}

            {else}
                <button type="submit" class="error disabled btn btn-default btn-md" disabled="disabled">{lang 'Module path id not valid!'}</button><br />
            {/if}
            <hr /><br />
        {/each}
    </form>
{/if}
