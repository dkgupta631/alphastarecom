<?php

namespace Botble\Coops\Http\Controllers\Fronts;

use Botble\Base\Facades\BaseHelper;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Coops\Enums\CoopStatusEnum;
use Botble\Coops\Forms\Fronts\CoopRegistrationForm;
use Botble\Coops\Http\Requests\Fronts\CoopRegistrationRequest;
use Botble\Coops\Jobs\SendCoopEmailJob;
use Botble\Coops\Models\Coop;
use Botble\Marketplace\Models\Store;
use Botble\SeoHelper\Facades\SeoHelper;
use Botble\Theme\Facades\Theme;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PublicCoopController extends Controller
{
    public function index(Request $request)
    {
        $search = BaseHelper::stringify(BaseHelper::clean($request->input('q')));
        $coopId = $request->integer('coop');
        $selectedSector = $request->input('sector');

        Theme::breadcrumb()->add(trans('plugins/coops::coops.public.title'), route('coops.public.index'));

        SeoHelper::setTitle(trans('plugins/coops::coops.public.title'));

        $sectors = Coop::query()
            ->where('status', CoopStatusEnum::ACTIVE)
            ->whereNotNull('sector')
            ->where('sector', '<>', '')
            ->pluck('sector')
            ->unique(fn ($sector) => strtolower($sector))
            ->mapWithKeys(function ($sector) {
                return [strtolower($sector) => Str::studly(Str::lower($sector))];
            })
            ->all();

        $coops = Coop::query()
            ->with(['stores', 'members'])
            ->where('status', CoopStatusEnum::ACTIVE)
            ->when($search, function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery
                        ->where('email', 'LIKE', '%'.$search.'%')
                        ->orWhere('govt_registration_id', 'LIKE', '%'.$search.'%');
                });
            })
            ->when($coopId, function ($query) use ($coopId): void {
                $query->whereKey($coopId);
            })
            ->when($selectedSector, function ($query) use ($selectedSector): void {
                $query->whereRaw('LOWER(sector) = ?', [strtolower($selectedSector)]);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Theme::scope('coops.index', compact('coops', 'search', 'coopId', 'sectors', 'selectedSector'), 'plugins/coops::themes.index')->render();
    }

    public function create()
    {
        $form = CoopRegistrationForm::create();
        $stores = Store::query()->orderBy('name', 'asc')->pluck('name', 'id')->all();

        return Theme::scope('coops.register', compact('form', 'stores'), 'plugins/coops::themes.register')->render();
    }

    public function store(CoopRegistrationRequest $request): BaseHttpResponse
    {
        $data = $request->validated();
        $data['status'] = 'pending';
        unset($data['members'], $data['stores']);

        if ($request->hasFile('logo')) {
            $data['logo'] = Storage::disk('public')->putFile('coops', $request->file('logo'));
        }

        $coop = Coop::query()->create($data);
        $coop->stores()->sync(collect($request->input('stores', []))->filter()->unique()->values()->all());

        foreach (Arr::wrap($request->input('members', [])) as $index => $member) {
            $profileImagePath = null;

            if ($request->hasFile("members.$index.profile_image")) {
                $profileImagePath = Storage::disk('public')->putFile('coops/members', $request->file("members.$index.profile_image"));
            }

            $coop->members()->create([
                'name' => Arr::get($member, 'name'),
                'phone' => Arr::get($member, 'phone'),
                'designation' => Arr::get($member, 'designation'),
                'profile_image' => $profileImagePath,
                'sort_order' => $index,
            ]);
        }

        SendCoopEmailJob::dispatch(
            'registration-submitted',
            $coop->email,
            [
                'organization_name' => $coop->name,
                'registration_id' => $coop->govt_registration_id,
                'organization_type' => $coop->organization_type_label,
                'submitted_on' => $coop->created_at->format('Y-m-d H:i:s'),
            ]
        );

        return BaseHttpResponse::make()->setMessage(trans('plugins/coops::coops.submitted_successfully'))->setPreviousUrl(route('coops.register'));
    }
}
