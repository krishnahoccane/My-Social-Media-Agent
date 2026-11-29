@extends('layouts.app')

@section('title', 'Approvals & Collaboration')

@section('content')
@livewire('approvals.approval-dashboard', ['scope' => $scope ?? 'all'])
@endsection
