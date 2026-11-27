@php
    $statusNormalized = strtolower((string) $currentStatus);
    $statusBadgeStyle = match ($statusNormalized) {
        'completed', 'delivered', 'approved', 'confirm', 'paid' => 'background:#dcfce7;color:#166534;border:1px solid #86efac;',
        'cancelled', 'canceled', 'rejected' => 'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;',
        'pending', 'processing', 'partial' => 'background:#fef3c7;color:#92400e;border:1px solid #fcd34d;',
        default => 'background:#e0e7ff;color:#1e40af;border:1px solid #c7d2fe;',
    };

    $orderNetAmount = null;
    $orderPaidAmount = null;
    $orderDueAmount = null;
    if ($order) {
        if ($orderType === 'pos_order') {
            $orderNetAmount = (float) ($order->payable_amount ?? 0);
            $orderPaidAmount = (float) ($order->paid_amount ?? 0);
            $orderDueAmount = (float) ($order->due_amount ?? 0);
        } elseif ($orderType === 'dealer_order') {
            $orderNetAmount = (float) ($order->grand_total ?? 0);
            $orderPaidAmount = (float) ($order->paid ?? 0);
            $orderDueAmount = (float) ($order->due ?? 0);
        } elseif ($orderType === 'web_order') {
            $orderNetAmount = (float) ($order->total ?? 0);
        } elseif ($orderType === 'draft_order') {
            $orderNetAmount = (float) ($order->grand_total ?? 0);
        }
    }

    $moneyKeys = ['amount', 'total_amount', 'payable_amount', 'paid_amount', 'due_amount', 'remaining_due', 'grand_total', 'discount', 'discount_amount', 'promotional_discount', 'subtotal', 'unit_price', 'price'];
@endphp

<div class="order-history-wrapper" style="font-size: 13px; color: #1e293b;">
    <!-- Compact Header Summary Card -->
    <div class="mb-2 p-2 rounded" style="background: #ffffff; border: 1px solid #e2e8f0; box-shadow: 0 1px 2px rgba(15,23,42,0.04);">
        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
            <div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                    <span style="background: #f1f5f9; color: #475569; font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.3px;">
                        {{ $typeLabel }}
                    </span>
                    <span style="{{ $statusBadgeStyle }} font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 999px; text-transform: uppercase;">
                        {{ ucfirst(str_replace('_', ' ', $currentStatus)) }}
                    </span>
                    <span style="background: #0f172a; color: #ffffff; font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 999px;">
                        {{ $activities->count() }} {{ $activities->count() === 1 ? 'Event' : 'Events' }}
                    </span>
                </div>
                <div class="mt-50 font-weight-bolder fw-bold" style="font-size: 15px; color: #0f172a;">
                    {{ $orderNumber }}
                    @if($order && method_exists($order, 'trashed') && $order->trashed())
                        <span style="background:#fee2e2;color:#991b1b;font-size:10px;padding:1px 6px;border-radius:4px;margin-left:4px;">Trashed</span>
                    @endif
                </div>
            </div>

            @if($orderNetAmount !== null)
                <div class="d-flex align-items-center flex-wrap" style="gap: 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 6px 10px; font-size: 12px;">
                    <div>
                        <span class="text-muted d-block" style="font-size: 10px; text-transform: uppercase; font-weight: 600;">Payable</span>
                        <strong style="color: #0f172a;">৳{{ number_format($orderNetAmount, 2) }}</strong>
                    </div>
                    @if($orderPaidAmount !== null)
                        <div style="border-left: 1px solid #cbd5e1; padding-left: 10px;">
                            <span class="text-muted d-block" style="font-size: 10px; text-transform: uppercase; font-weight: 600;">Paid</span>
                            <strong style="color: #15803d;">৳{{ number_format($orderPaidAmount, 2) }}</strong>
                        </div>
                    @endif
                    @if($orderDueAmount !== null)
                        <div style="border-left: 1px solid #cbd5e1; padding-left: 10px;">
                            <span class="text-muted d-block" style="font-size: 10px; text-transform: uppercase; font-weight: 600;">Due</span>
                            <strong style="color: {{ $orderDueAmount > 0 ? '#dc2626' : '#64748b' }};">৳{{ number_format($orderDueAmount, 2) }}</strong>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <!-- Timeline Body -->
    @if($activities->isEmpty())
        <div class="text-center py-4 bg-white rounded" style="border: 1px solid #e2e8f0;">
            <div class="mb-1">
                <i data-feather="clock" style="width: 38px; height: 38px; stroke: #94a3b8;"></i>
            </div>
            <h6 class="text-muted mb-25 font-weight-bold">No activity records found for this order.</h6>
            <p class="text-muted small mb-0">Lifecycle events will appear here automatically as the order progresses.</p>
        </div>
    @else
        <div class="order-activity-timeline position-relative" style="margin-left: 16px; padding-left: 22px; border-left: 2px solid #cbd5e1; padding-top: 4px; padding-bottom: 2px;">
            @foreach($activities as $act)
                @php
                    $actionBadge = $act->action_badge;
                    $actorBadge  = $act->actor_badge;
                    $hasProps    = !empty($act->properties) && is_array($act->properties);
                @endphp
                <div class="timeline-event position-relative" style="margin-bottom: {{ $loop->last ? '2px' : '10px' }};">
                    <!-- Icon Pin (centered cleanly on the 2px timeline border, never clipped) -->
                    <div class="timeline-pin position-absolute"
                         style="left: -37px; top: 8px; width: 28px; height: 28px; border-radius: 50%; background: {{ $actionBadge['bg'] }}; border: 2px solid {{ $actionBadge['border'] }}; display: flex; align-items: center; justify-content: center; z-index: 2; box-shadow: 0 1px 3px rgba(0,0,0,0.08);">
                        <i data-feather="{{ $actionBadge['icon'] }}" style="width: 13px; height: 13px; stroke: {{ $actionBadge['color'] }};"></i>
                    </div>

                    <!-- Event Card -->
                    <div class="bg-white rounded" style="border: 1px solid #e2e8f0; padding: 10px 12px; box-shadow: 0 1px 2px rgba(15,23,42,0.03);">
                        <!-- Card Header: Badges & Timestamp -->
                        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 6px; margin-bottom: 6px;">
                            <div class="d-flex align-items-center flex-wrap" style="gap: 5px;">
                                <span style="background-color: {{ $actionBadge['bg'] }}; color: {{ $actionBadge['color'] }}; border: 1px solid {{ $actionBadge['border'] }}; font-weight: 700; font-size: 10.5px; padding: 2px 7px; border-radius: 4px; text-transform: uppercase; line-height: 1.3;">
                                    {{ $actionBadge['label'] }}
                                </span>
                                <span style="background-color: {{ $actorBadge['bg'] }}; color: {{ $actorBadge['color'] }}; font-weight: 600; font-size: 10.5px; padding: 2px 7px; border-radius: 4px; line-height: 1.3; display: inline-flex; align-items: center;">
                                    <i data-feather="{{ $actorBadge['icon'] }}" style="width: 10px; height: 10px; margin-right: 3px;"></i>
                                    {{ $actorBadge['label'] }}
                                </span>
                            </div>

                            <div class="text-right" style="font-size: 11.5px; line-height: 1.25;">
                                <span class="font-weight-bold fw-semibold text-dark">
                                    <i data-feather="calendar" style="width: 11px; height: 11px; margin-right: 2px;"></i>{{ $act->formatted_time }}
                                </span>
                                <span class="text-muted ml-25 ms-1" style="font-size: 10.5px;">({{ $act->relative_time }})</span>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="font-weight-bold fw-semibold text-dark" style="font-size: 13px; line-height: 1.4; margin-bottom: 6px;">
                            {{ $act->description }}
                        </div>

                        <!-- Performed By & Status Transition inline bar -->
                        <div class="d-flex align-items-center justify-content-between flex-wrap rounded" style="background: #f8fafc; border: 1px solid #edf2f7; padding: 5px 8px; font-size: 11.5px; gap: 6px;">
                            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                <span class="text-muted">By:</span>
                                <strong class="text-dark">{{ $act->actor_name }}</strong>
                                @if($act->actor_id)
                                    <span style="background: #e2e8f0; color: #334155; font-size: 10px; padding: 1px 5px; border-radius: 4px;">ID #{{ $act->actor_id }}</span>
                                @endif

                                @if($act->from_status || $act->to_status)
                                    <span class="text-muted mx-25">|</span>
                                    <span style="background: #e2e8f0; color: #475569; font-size: 10.5px; font-weight: 600; padding: 1px 6px; border-radius: 4px;">
                                        {{ ucfirst(str_replace('_', ' ', $act->from_status ?? 'Initial')) }}
                                    </span>
                                    <i data-feather="arrow-right" style="width: 12px; height: 12px; stroke: #64748b;"></i>
                                    <span style="background: #dcfce7; color: #166534; font-size: 10.5px; font-weight: 700; padding: 1px 6px; border-radius: 4px;">
                                        {{ ucfirst(str_replace('_', ' ', $act->to_status ?? 'N/A')) }}
                                    </span>
                                @endif
                            </div>

                            @if($act->ip_address)
                                <div class="text-muted" style="font-size: 11px;">
                                    <i data-feather="globe" style="width: 10px; height: 10px; margin-right: 2px;"></i> {{ $act->ip_address }}
                                </div>
                            @endif
                        </div>

                        <!-- Remarks / Comments (if applicable) -->
                        @if(!empty($act->remarks))
                            <div class="rounded mt-1" style="background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 5px 8px; font-size: 11.5px;">
                                <strong><i data-feather="message-square" style="width: 11px; height: 11px; margin-right: 3px;"></i> Remarks:</strong>
                                <span>{{ $act->remarks }}</span>
                            </div>
                        @endif

                        <!-- Collapsible Additional Details / Properties -->
                        @if($hasProps)
                            <div class="mt-1">
                                <button class="btn btn-sm btn-outline-secondary toggle-history-details" type="button" data-target-box="#details-{{ $act->id }}" aria-expanded="false" style="font-size: 10.5px; padding: 2px 8px; border-radius: 4px;">
                                    <i data-feather="list" style="width: 11px; height: 11px; margin-right: 3px;"></i> View Event Details
                                </button>
                                <div id="details-{{ $act->id }}" style="display: none; margin-top: 6px;">
                                    <div class="table-responsive rounded" style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 6px 8px;">
                                        <table class="table table-sm table-borderless mb-0" style="font-size: 11.5px;">
                                            <tbody>
                                                @foreach($act->properties as $propKey => $propVal)
                                                    <tr>
                                                        <th style="width: 34%; padding: 2px 4px;" class="text-capitalize text-muted font-weight-bold">{{ str_replace('_', ' ', $propKey) }}:</th>
                                                        <td style="width: 66%; padding: 2px 4px;">
                                                            @if(is_array($propVal))
                                                                <pre class="mb-0 bg-white p-1 rounded border" style="font-size: 10.5px; max-height: 120px; overflow-y: auto;">{{ json_encode($propVal, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                                            @elseif(is_bool($propVal))
                                                                <span class="badge badge-light-info">{{ $propVal ? 'Yes' : 'No' }}</span>
                                                            @elseif(is_numeric($propVal) && in_array(strtolower((string) $propKey), $moneyKeys, true))
                                                                <strong>৳{{ number_format((float) $propVal, 2) }}</strong>
                                                            @else
                                                                <strong>{{ (string) $propVal }}</strong>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
