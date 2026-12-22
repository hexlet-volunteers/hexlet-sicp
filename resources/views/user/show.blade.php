@extends('layouts.app')

@php
  /**
   * @var \App\DTO\User\UserShowPageData $pageData
   */
@endphp
@section('description', $pageData->user->name)
@section('content')
  <div class="row my-4">
    <div class="col-12 col-md-3">
      <div class="sticky-top pt-4 mb-2 x-z-index-0">
        <img class="w-100 img-fluid" src="{{ $pageData->user->present()->getProfileImageLink() }}" alt="User avatar">
        <h1 class="h4 text-break my-2">{{ $pageData->user->name }}</h1>
        <div class="h5">
          <span class="bi bi-trophy-fill"></span>
          <span>{{ $pageData->position }}</span>
          <a class="h6" href="{{ route('top.index') }}">
            {{ __('user.show.statistics.rating') }}
          </a>
        </div>
        <div class="h5">
          <span class="bi bi-award"></span>
          <span>{{ $pageData->points }}</span>
          <span class="h6 text-secondary"> {{ trans_choice('user.show.statistics.points', $pageData->points) }}</span>
        </div>
        <div class="text-secondary">
          {{ __('user.show.statistics.created_at') }}
          @if (App::isLocale('ru'))
            {{ $pageData->user->created_at->isoFormat('DD MMMM YYYY') }}
          @else
            {{ $pageData->user->created_at->isoFormat('MMMM Do YYYY') }}
          @endif
        </div>
        <div class="mt-3">
          @if ($pageData->user->github_name)
            <span>
              <a class="x-link-without-decoration mr-3 mb-2 text-dark" target="_blank" rel="noopener noreferrer"
                href="https://github.com/{{ $pageData->user->github_name }}">
                <i class="bi bi-github icon-2x"></i>
              </a>
            </span>
          @endif
        </div>
        @can('update', $pageData->user)
          <div class="small mt-4">
            <a class="text-muted" href="{{ route('settings.profile.index') }}">
              {{ __('user.show.statistics.edit_profile') }}
            </a>
          </div>
        @endcan
      </div>
    </div>
    <div class="col-12 col-md-9 my-4">
      <div class="shadow rounded p-3 mb-5">
        <div class="h2 text-center text-secondary mb-2">
          {{ __('user.show.statistics.statistics') }}
        </div>
        <div class="row no-gutters my-2">
          <div class="col-4 col-md text-center my-2">
            <div class="h2 text-info">
              {{ $pageData->user->chapterMembers->count() }}
            </div>
            <div class="text-secondary">
              {{ trans_choice('user.show.statistics.chapter_members', $pageData->user->chapterMembers->count()) }}
            </div>
          </div>
          <div class="col-4 col-md text-center my-2">
            <div class="h2 text-info">
              {{ $pageData->user->exerciseMembers()->finished()->count() }}
            </div>
            <div class="text-secondary">
              {{ trans_choice('user.show.statistics.exercise_members', $pageData->user->exerciseMembers->count()) }}
            </div>
          </div>
          <div class="col-4 col-md text-center my-2">
            <a class="text-decoration-none" href="{{ route('users.comments.index', [$pageData->user]) }}">
              <div class="h2 text-info">
                {{ $pageData->user->comments->count() }}
              </div>
              <div class="text-secondary">
                {{ trans_choice('user.show.statistics.comments', $pageData->user->comments->count()) }}
              </div>
            </a>
          </div>
        </div>
        <div class="col-md-12">
          @include('components.activity_chart', ['activityChart' => $pageData->activityChart])
        </div>
      </div>

      <div class="shadow rounded p-3 mb-5">
        <div class="h3 text-center text-secondary mb-3">
          {{ __('user.show.statistics.chapters_progress') }}
        </div>
        <div class="chapter-progress">
          @foreach ($pageData->chaptersProgress as $chapterProgress)
            @include('partials.user_chapter_partial', ['progress' => $chapterProgress])
          @endforeach
        </div>
      </div>
    </div>
  </div>
@endsection
