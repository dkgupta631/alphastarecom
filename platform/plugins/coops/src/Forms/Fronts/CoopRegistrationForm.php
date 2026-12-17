<?php

namespace Botble\Coops\Forms\Fronts;

use Botble\Base\Forms\FieldOptions\ButtonFieldOption;
use Botble\Base\Forms\FieldOptions\FileFieldOption;
use Botble\Base\Forms\FieldOptions\SelectFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\FormAbstract;
use Botble\Coops\Http\Requests\Fronts\CoopRegistrationRequest;
use Botble\Coops\Models\Coop;
use Botble\Ecommerce\Forms\Fronts\Auth\FieldOptions\TextFieldOption;

class CoopRegistrationForm extends FormAbstract
{
    public function setup(): void
    {
        $this
            ->contentOnly()
            ->setValidatorClass(CoopRegistrationRequest::class)
            ->formClass('coops-registration-form')
            ->setUrl(route('coops.register.store'))
            ->add('name', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.name'))->required())
            ->add('govt_registration_id', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.govt_registration_id'))->required())
            ->add('country_registered', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.country_registered'))->required())
            ->add('address', TextareaField::class, TextareaFieldOption::make()->label(trans('plugins/coops::coops.fields.address'))->rows(3)->required())
            ->add('telephone_number', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.telephone_number'))->required())
            ->add('whatsapp_number', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.whatsapp_number')))
            ->add('telegram_number', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.telegram_number')))
            ->add('principal_contact_name', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.principal_contact_name'))->required())
            ->add('email', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.email'))->required()->attributes(['type' => 'email']))
            ->add('organization_type', SelectField::class, SelectFieldOption::make()->label(trans('plugins/coops::coops.fields.organization_type'))->choices(Coop::organizationTypes())->required())
            ->add('other_organization_type', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.other_organization_type')))
            ->add('description', TextareaField::class, TextareaFieldOption::make()->label(trans('plugins/coops::coops.fields.description'))->rows(4)->required())
            ->add('sector', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.sector'))->required())
            ->add('sector_description', TextareaField::class, TextareaFieldOption::make()->label(trans('plugins/coops::coops.fields.sector_description'))->rows(3))
            ->add('logo', 'file', FileFieldOption::make()->label(trans('plugins/coops::coops.fields.logo'))->attributes(['accept' => 'image/*']))
            ->add('submit', 'submit', ButtonFieldOption::make()->label(trans('plugins/coops::coops.actions.submit'))->cssClass('ps-btn ps-btn--fullwidth'));
    }
}
