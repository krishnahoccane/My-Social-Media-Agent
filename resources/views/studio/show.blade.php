@extends('layouts.app')

@section('title', $project->title . ' · Content Studio')

@section('content')
@livewire('studio.content-studio-workspace', ['project' => $project])
@endsection
