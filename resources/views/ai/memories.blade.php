@extends('layouts.app')

@section('title', 'Brand Memories')
@section('page_title', 'Brand Memories')

@section('content')
<x-ui.breadcrumbs :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Brand Memories']]" />
@livewire('ai.brand-memories-manager')
@endsection
