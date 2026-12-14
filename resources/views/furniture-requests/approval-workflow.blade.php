<section class="app-register__surface furniture-request__section" aria-labelledby="furniture-approval-workflow">
    <h3 id="furniture-approval-workflow">{{ $ui->label('Approval workflow') }}</h3>
{{--    <p class="furniture-request__hint">{{ __('Preview for the signed-in applicant. This does not start a workflow or notify anyone.') }}</p>--}}

    @if ($workflowNotice !== null)
        <p class="text-muted mb-0">{{ $workflowNotice }}</p>
    @else
        <div class="table-responsive">
            <table class="table app-register__table mb-0" aria-labelledby="furniture-approval-workflow">
                <thead>
                    <tr>
                        @foreach (['Order', 'Approval step', 'Approvers', 'Result'] as $heading)
                            <th scope="col">{{ $ui->label($heading) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($workflowSteps as $step)
                        <tr>
                            <td>{{ $step['order'] }}</td>
                            <th scope="row">{{ $step['step'] }}</th>
                            <td>
                                @forelse ($step['candidates'] as $candidate)
                                    <div>{{ $candidate['name'] }}
                                        @if ($candidate['note'])
                                            <small class="text-muted d-block">{{ $candidate['note'] }}</small>
                                        @endif
                                    </div>
                                @empty
                                    {{ __('None') }}
                                @endforelse
                            </td>
                            <td>
                                @if (count($step['candidates']) > 1)
                                    @php($eligibleCount = collect($step['candidates'])->whereNull('note')->count())
                                    @if ($eligibleCount === 0)
                                        {{ __('No eligible approvers found.') }}
                                    @else
                                        {{ trans_choice(':count eligible approver found.|:count eligible approvers found.', $eligibleCount) }}
                                    @endif
                                @else
                                    {{ $step['status'] }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
