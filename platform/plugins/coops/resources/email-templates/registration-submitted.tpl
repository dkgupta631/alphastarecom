{{ header }}

<div class="bb-main-content">
    <table class="bb-box" cellpadding="0" cellspacing="0">
        <tbody>
            <tr>
                <td class="bb-content bb-pb-0" align="center">
                    <table class="bb-icon bb-icon-lg bb-bg-blue" cellspacing="0" cellpadding="0">
                        <tbody>
                            <tr>
                                <td valign="middle" align="center">
                                    <img src="{{ 'mail' | icon_url }}" class="bb-va-middle" width="40" height="40" alt="Icon" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <h1 class="bb-text-center bb-m-0 bb-mt-md">{{ 'plugins/coops::coops.email_templates.registration_submitted_title' | trans }}</h1>
                </td>
            </tr>
            <tr>
                <td class="bb-content">
                    <p>{{ 'plugins/coops::coops.email_templates.dear_organization' | trans({'organization_name': organization_name}) }}</p>
                    <p>{{ 'plugins/coops::coops.email_templates.registration_submitted_message' | trans }}</p>

                    <table class="bb-table" cellspacing="0" cellpadding="0">
                        <tbody>
                            <tr>
                                <td>{{ 'plugins/coops::coops.email.organization_name' | trans }}</td>
                                <td class="bb-font-strong bb-text-left">{{ organization_name }}</td>
                            </tr>
                            <tr>
                                <td>{{ 'plugins/coops::coops.email.registration_id' | trans }}</td>
                                <td class="bb-font-strong bb-text-left">{{ registration_id }}</td>
                            </tr>
                            <tr>
                                <td>{{ 'plugins/coops::coops.email.organization_type' | trans }}</td>
                                <td class="bb-font-strong bb-text-left">{{ organization_type }}</td>
                            </tr>
                            <tr>
                                <td>{{ 'plugins/coops::coops.email.submitted_on' | trans }}</td>
                                <td class="bb-font-strong bb-text-left">{{ submitted_on }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <p>{{ 'plugins/coops::coops.email_templates.registration_submitted_followup' | trans }}</p>
                    <p>{{ 'plugins/coops::coops.email_templates.regards' | trans | raw }}</p>
                </td>
            </tr>
        </tbody>
    </table>
</div>

{{ footer }}