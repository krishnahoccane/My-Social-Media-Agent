@extends('layouts.app')

@section('title', 'Social Media Publishing')

@section('content')
@livewire('publishing.publishing-dashboard', ['scope' => $scope ?? 'all'])
@endsection
