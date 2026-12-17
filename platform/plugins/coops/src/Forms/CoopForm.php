<?php

namespace Botble\Coops\Forms;

use Botble\Base\Forms\FieldOptions\EmailFieldOption;
use Botble\Base\Forms\FieldOptions\MediaImageFieldOption;
use Botble\Base\Forms\FieldOptions\SelectFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\MediaImageField;
use Botble\Base\Forms\Fields\MultiCheckListField;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\FormAbstract;
use Botble\Coops\Enums\CoopStatusEnum;
use Botble\Coops\Http\Requests\CoopRequest;
use Botble\Coops\Models\Coop;
use Botble\Marketplace\Models\Store;

class CoopForm extends FormAbstract
{
    public function setup(): void
    {
        $organizationTypes = Coop::organizationTypes();
        $stores = Store::query()->orderBy('name', 'asc')->pluck('name', 'id')->all();
        $selectedStores = [];

        if ($this->getModel() && $this->getModel()->getKey()) {
            $selectedStores = $this->getModel()->stores()->pluck('mp_stores.id')->all();
        }

        $this
            ->model(Coop::class)
            ->setValidatorClass(CoopRequest::class)
            ->add('name', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.name'))->required())
            ->add('govt_registration_id', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.govt_registration_id'))->required())
            ->add('country_registered', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.country_registered'))->required())
            ->add('address', TextareaField::class, TextareaFieldOption::make()->label(trans('plugins/coops::coops.fields.address'))->rows(3)->required())
            ->add('telephone_number', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.telephone_number'))->required())
            ->add('whatsapp_number', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.whatsapp_number')))
            ->add('telegram_number', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.telegram_number')))
            ->add('principal_contact_name', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.principal_contact_name'))->required())
            ->add('email', 'email', EmailFieldOption::make()->label(trans('plugins/coops::coops.fields.email'))->required())
            ->add('organization_type', SelectField::class, SelectFieldOption::make()->label(trans('plugins/coops::coops.fields.organization_type'))->choices($organizationTypes)->required())
            ->add('other_organization_type', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.other_organization_type')))
            ->add('description', TextareaField::class, TextareaFieldOption::make()->label(trans('plugins/coops::coops.fields.description'))->rows(4)->required())
            ->add('sector', TextField::class, TextFieldOption::make()->label(trans('plugins/coops::coops.fields.sector'))->required())
            ->add('sector_description', TextareaField::class, TextareaFieldOption::make()->label(trans('plugins/coops::coops.fields.sector_description'))->rows(3))
            ->add('stores[]', MultiCheckListField::class, [
                'label' => trans('plugins/coops::coops.fields.stores'),
                'choices' => $stores,
                'value' => old('stores', $selectedStores),
            ])
            ->add('logo', MediaImageField::class, MediaImageFieldOption::make()->label(trans('plugins/coops::coops.fields.logo')))
            ->add('banner', MediaImageField::class, MediaImageFieldOption::make()->label(trans('plugins/coops::coops.fields.banner')))
            ->add('status', SelectField::class, SelectFieldOption::make()->label(trans('plugins/coops::coops.fields.status'))->choices(CoopStatusEnum::labels())->required())
            ->add('rejection_reason', TextareaField::class, TextareaFieldOption::make()->label(trans('plugins/coops::coops.fields.rejection_reason'))->rows(3));
    }
}
