@extends('layouts.app')
@php
  use App\Helpers\MarkdownHelper;

  /**
   * @var \App\DTO\Exercise\ExerciseShowPageData $pageData
   */

@endphp
@section('title')
  {{ getTitleContent(__('exercise.exercise', ['exercise' => $pageData->exercise->getFullTitle()])) }}
@endsection
@section('description')
  {{ __('exercise.exercise') }} {{ $pageData->exercise->path }} {{ $pageData->exercise->getTitle() }}
  {{ __('exercise.show.description') }}
@endsection
@section('content')
  {{ Breadcrumbs::render('exercise', $pageData->exercise) }}
  <div class="row justify-content-center">
    <div
      class="sticky-top col-md-12 d-flex {{ $pageData->previousExercise->exists ? 'justify-content-between' : 'justify-content-end' }}">
      @if ($pageData->previousExercise->exists)
        <a class="mr-auto text-decoration-none" href="{{ route('exercises.show', $pageData->previousExercise) }}">
          <i class="bi bi-arrow-left"></i>
          @lang('exercise.show.previous')
        </a>
      @endif
      @if ($pageData->nextExercise->exists)
        <a class="ml-auto text-decoration-none" href="{{ route('exercises.show', $pageData->nextExercise) }}">
          @lang('exercise.show.next')
          <i class="bi bi-arrow-right"></i>
        </a>
      @endif
    </div>
  </div>
  <div class="row">
    <div class="col-md-6 mt-2">
      <div class="card">
        <ul class="justify-content-center flex-shrink-0 nav nav-tabs" id="pills-tab" role="tablist">
          <li class="nav-item" role="presentation">
            <a class="nav-link active" id="exercise-description-tab" data-bs-toggle="pill" href="#exercise-description"
              role="tab" aria-controls="exercise-description"
              aria-selected="true">{{ __('exercise.show.description-tab') }}</a>
          </li>
          <li class="nav-item" role="presentation">
            <a class="nav-link" id="exercise-discussion-tab" data-bs-toggle="pill" href="#exercise-discussion"
              role="tab" aria-controls="exercise-discussion"
              aria-selected="false">{{ __('exercise.show.discussion-tab') }}</a>
          </li>
        </ul>
        <div class="tab-content card-body" id="pills-tabContent">
          <div class="tab-pane fade show active" id="exercise-description" role="tabpanel"
            aria-labelledby="exercise-description-tab">
            <h1 class="mb-2 h3">
              {{ $pageData->exercise->getTitle() }}
              <sup class="h6">
                <a class="text-muted" target="_blank" href="{{ getExerciseOriginLink($pageData->exercise) }}"
                  data-bs-toggle="tooltip" data-bs-placement="right" title="{{ __('layout.common.origin') }}">
                  <i class="bi bi-box-arrow-up-right"></i>
                </a>
              </sup>
            </h1>
            {!! MarkdownHelper::text(getExerciseDescription($pageData->exercise)) !!}
            <hr>
            <div>
              @auth
                <div class="d-flex justify-content-start gap-2 mb-4">
                  @if ($pageData->exercise->solutions()->exists())
                    <a class="btn btn-secondary"
                      href="{{ route('solutions.index', ['filter' => ['exercise_id' => $pageData->exercise->id]]) }}"
                      role="button">
                      {{ __('views.exercise.show.buttons.show_solutions') }}
                    </a>
                  @endif

                  @if (!$pageData->isShowSavedSolutionsButton)
                    <a href="{{ route('solutions.index', ['filter' => ['exercise_id' => $pageData->exercise->id, 'user_id' => $pageData->authUser->id]]) }}"
                      class="btn btn-primary">{{ __('solution.show_solution') }}</a>
                  @endif

                  @if ($pageData->exercise->users->isEmpty())
                    <p class="mb-0">{{ __('exercise.show.nobody_completed') }}</p>
                  @else
                    @include('exercise._modal.completed_by', ['exercise' => $pageData->exercise])
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                      data-bs-target="#modal-completed-by">
                      {{ __('exercise.show.who_completed') }}
                    </button>
                  @endif
                </div>
              @endauth
            </div>
          </div>
          <div class="tab-pane fade" id="exercise-discussion" role="tabpanel" aria-labelledby="exercise-discussion-tab">
            @comments(['model' => $pageData->exercise])
          </div>
        </div>
        <div class="card-body">
        </div>
      </div>
    </div>
    <div class="col-md-6 mt-2">
      <div id="codemirrorContainer"></div>
    </div>
  </div>
@endsection
@push('scripts')
  <script>
    const userId = "{{ $pageData->authUser->id }}";
    const exerciseId = "{{ $pageData->exercise->id }}";
    const locale = "{{ LaravelLocalization::getCurrentLocale() }}";
    const solutionsUrl = "{{ route('solutions.index') }}";
    window.sicpEditorData = {
      userId,
      exerciseId,
      locale,
      solutionsUrl
    };
  </script>
  @viteReactRefresh
  @vite('resources/js/editor.js')
@endpush
