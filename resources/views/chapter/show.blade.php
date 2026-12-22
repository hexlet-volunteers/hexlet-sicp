@extends('layouts.app')
@php
  /**
   * @var \App\DTO\Chapter\ChapterShowPageData $pageData
   */
@endphp
@section('title')
  {{ getTitleContent(__('chapter.chapter', ['chapter' => $pageData->chapter->getFullTitle()])) }}
@endsection
@section('description')
  @foreach (Breadcrumbs::generate('chapter', $pageData->chapter) as $breadcrumb)
    {{ $breadcrumb->title }} /
  @endforeach
@endsection
@section('content')
  {{ Breadcrumbs::render('chapter', $pageData->chapter) }}
  <div class="row justify-content-center">
    <div
      class="sticky-lg-top col-md-12 d-flex {{ $pageData->previousChapter->exists ? 'justify-content-between' : 'justify-content-end' }}">
      @if ($pageData->previousChapter->exists)
        <a class="mr-auto" href="{{ route('chapters.show', $pageData->previousChapter) }}">@lang('chapter.show.previous_chapter')</a>
      @endif
      @if ($pageData->nextChapter->exists)
        <a class="ml-auto" href="{{ route('chapters.show', $pageData->nextChapter) }}">@lang('chapter.show.next_chapter')</a>
      @endif
    </div>
    <div class="col-md-8">
      <small>
        @if ($pageData->chapter->parent)
          <a href="{{ route('chapters.show', $pageData->chapter->parent) }}">
            {{ App\Helpers\ChapterHelper::fullChapterName($pageData->chapter->parent->path) }}
          </a>
        @endif
      </small>
      <h1 class="h2">
        {{ $pageData->chapter->getFullTitle() }}
        <small>
          <a class="text-muted" target="_blank" href="{{ getChapterOriginLink($pageData->chapter) }}"
            data-bs-toggle="tooltip" data-bs-placement="right" title="{{ __('layout.common.origin') }}">
            <i class="bi bi-box-arrow-up-right"></i>
          </a>
        </small>
      </h1>
      <ul>
        @foreach ($pageData->chapter->children as $child)
          <li>
            <h2 class="h5">
              <a href="{{ route('chapters.show', $child) }}">
                {{ App\Helpers\ChapterHelper::fullChapterName($child->path) }}
              </a>
            </h2>
          </li>
        @endforeach
      </ul>
      @if ($pageData->chapter->can_read)
        @auth
          @if ($pageData->currentChapterMember->isFinished())
            <span class="text-decoration-none text-muted">@lang('chapter.members.finished')</span><i
              class="bi bi-check-lg text-success"></i>
          @elseif ($pageData->currentChapterMember->mayFinish())
            {{-- TODO: fix confirm messages --}}
            <a href="{{ route('chapters.members.finish', $pageData->chapter) }}" class="text-decoration-none"
              data-confirm="{{ __('chapter.members.confirm_finish', ['chapter_path' => $pageData->chapter->path]) }}"
              data-method="put">
              {{ __('chapter.members.finish') }}
            </a>
          @endif
        @endauth
      @endif
      @if ($pageData->chapter->exercises->isNotEmpty())
        <p>{{ __('chapter.show.exercises_list') }}:</p>
        <ul>
          @foreach ($pageData->chapter->exercises as $exercise)
            <li><a href="{{ route('exercises.show', $exercise) }}">{{ $exercise->path }}
                . {{ $exercise->getTitle() }}</a></li>
          @endforeach
        </ul>
      @endif
      @comments(['model' => $pageData->chapter])
    </div>
  </div>
@endsection
