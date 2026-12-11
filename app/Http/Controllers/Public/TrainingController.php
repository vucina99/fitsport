<?php

namespace App\Http\Controllers\Public;

use App\Content\Programme;
use App\Content\Programmes;
use App\Content\Timetable;
use Inertia\Response;

class TrainingController extends PublicController
{
    public function __invoke(Programmes $programmes, Timetable $timetable): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('trainings');
        // The coaches who lead each programme's classes in the timetable.
        $coaches = $timetable->coachesByProgramme();

        return $this->render('public/Trainings', $this->pageSeo('trainings', $page), [
            'page' => $this->presenter->page($page, $locale),
            'types' => array_map(fn (Programme $programme) => [
                ...$this->presenter->trainingType($programme, $locale),
                'trainers' => $coaches[$programme->slug] ?? [],
            ], $programmes->all()),
        ]);
    }
}
