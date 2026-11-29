@extends('layouts.app')

@section('title', $submission->title . ' · Approval Review')

@section('content')
@livewire('approvals.approval-review-workspace', ['submission' => $submission])
@endsection
