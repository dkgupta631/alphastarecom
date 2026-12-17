{{ header }}

<div class="bb-main-content">
    <table class="bb-box" cellpadding="0" cellspacing="0">
        <tbody>
            <tr>
                <td class="bb-content bb-pb-0" align="center">
                    <table class="bb-icon bb-icon-lg bb-bg-green" cellspacing="0" cellpadding="0">
                        <tbody>
                            <tr>
                                <td valign="middle" align="center">
                                    <img src="{{ 'check' | icon_url }}" class="bb-va-middle" width="40" height="40" alt="Icon" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <h1 class="bb-text-center bb-m-0 bb-mt-md">{{ 'plugins/coops::coops.email_templates.registration_approved_title' | trans }}</h1>
                </td>
            </tr>
            <tr>
                <td class="bb-content">
                    <p>{{ 'plugins/coops::coops.email_templates.dear_organization' | trans({'organization_name': organization_name}) }}</p>
                    <p>{{ 'plugins/coops::coops.email_templates.registration_approved_message' | trans }}</p>
                    <p><strong>{{ 'plugins/coops::coops.email.coop_id' | trans }}: {{ coop_id }}</strong></p>
                    <p>{{ 'plugins/coops::coops.email_templates.registration_approved_followup' | trans({'site_url': site_url}) }}</p>
                    <p>{{ 'plugins/coops::coops.email_templates.regards' | trans | raw }}</p>
                </td>
            </tr>
        </tbody>
    </table>
</div>

{{ footer }}