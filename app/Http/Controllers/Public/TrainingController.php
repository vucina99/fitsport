<?php

namespace App\Http\Controllers\Public;

use App\Models\TrainingType;
use Inertia\Response;

class TrainingController extends PublicController
{
    public function __invoke(): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('trainings');
        $types = TrainingType::query()->visibleToPublic()->ordered()->get();

        return $this->render('public/Trainings', $this->pageSeo('trainings', $page, hasDemoContent: $types->contains('is_demo', true)), [
            'page' => $this->presenter->page($page, $locale),
            'types' => $types->map(fn ($t) => $this->presenter->trainingType($t, $locale))->all(),
        ]);
    }
}
