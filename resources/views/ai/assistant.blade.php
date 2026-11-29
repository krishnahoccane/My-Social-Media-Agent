@extends('layouts.app')

@section('title', 'AI Marketing Manager')
@section('page_title', 'AI Marketing Manager')

@section('content')
<x-ui.breadcrumbs :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'AI Marketing Manager']]" />
@livewire('ai.marketing-chat')
@endsection
