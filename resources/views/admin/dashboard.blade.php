<x-app-layout>

    <div style="padding:24px;min-height:100%;background:#F9FAFB;">

        @if(session('success'))
            <div style="display:flex;align-items:center;gap:8px;background:#F0FDF4;border:1px solid #BBF7D0;color:#15803D;padding:10px 14px;border-radius:10px;font-size:12.5px;margin-bottom:20px;">
                <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
            </div>
        @endif

        {{-- ══════════════════════════════════════════════════════════════ --}}
        {{-- LAYER 1 — KPI Cards                                          --}}
        {{-- ══════════════════════════════════════════════════════════════ --}}
        @php
            $kpis = [
                [
                    'label'  => 'Patients inscrits',
                    'value'  => $stats['patients'],
                    'icon'   => 'bi-people-fill',
                    'iconBg' => '#EFF6FF',
                    'iconTx' => '#3B82F6',
                    'badge'  => '+12%',
                    'badgeBg'=> '#DCFCE7',
                    'badgeTx'=> '#15803D',
                    'sub'    => 'depuis ce mois',
                ],
                [
                    'label'  => 'Médecins actifs',
                    'value'  => $stats['medecins'],
                    'icon'   => 'bi-person-badge-fill',
                    'iconBg' => '#D6E7EF',
                    'iconTx' => '#0891B2',
                    'badge'  => 'Actifs',
                    'badgeBg'=> '#D6E7EF',
                    'badgeTx'=> '#0891B2',
                    'sub'    => 'disponibles',
                ],
                [
                    'label'  => "RDV aujourd'hui",
                    'value'  => $stats['rdv_today'],
                    'icon'   => 'bi-calendar-event-fill',
                    'iconBg' => '#FFF1F2',
                    'iconTx' => '#F43F5E',
                    'badge'  => 'Planifiés',
                    'badgeBg'=> '#FFE4E6',
                    'badgeTx'=> '#BE123C',
                    'sub'    => 'consultations',
                ],
                [
                    'label'  => "Taux d'annulation",
                    'value'  => $stats['taux_annulation'].'%',
                    'icon'   => 'bi-graph-down-arrow',
                    'iconBg' => '#FFFBEB',
                    'iconTx' => '#F59E0B',
                    'badge'  => $stats['rdv_annule'].' annulés',
                    'badgeBg'=> '#FEF3C7',
                    'badgeTx'=> '#B45309',
                    'sub'    => 'sur total RDV',
                ],
            ];
        @endphp

        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:20px;">
            @foreach($kpis as $k)
            <div style="background:#fff;border:1px solid #F1F5F9;border-radius:14px;padding:20px 20px 18px;">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:16px;">
                    <div style="width:36px;height:36px;border-radius:10px;background:{{ $k['iconBg'] }};display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="bi {{ $k['icon'] }}" style="font-size:15px;color:{{ $k['iconTx'] }};"></i>
                    </div>
                    <span style="font-size:10px;font-weight:700;padding:3px 8px;border-radius:6px;background:{{ $k['badgeBg'] }};color:{{ $k['badgeTx'] }};">{{ $k['badge'] }}</span>
                </div>
                <p style="font-size:28px;font-weight:800;color:#0F172A;line-height:1;letter-spacing:-.6px;margin:0 0 6px;">{{ $k['value'] }}</p>
                <p style="font-size:12px;font-weight:600;color:#64748B;margin:0 0 2px;">{{ $k['label'] }}</p>
                <p style="font-size:11px;color:#CBD5E1;margin:0;">{{ $k['sub'] }}</p>
            </div>
            @endforeach
        </div>

        {{-- ══════════════════════════════════════════════════════════════ --}}
        {{-- LAYER 2 — Chart + Mini Calendar                              --}}
        {{-- ══════════════════════════════════════════════════════════════ --}}
        @php
            $tot = max($stats['rdv_total'], 1);
            $wP  = $stats['rdv_total'] > 0 ? round($stats['rdv_planifie'] / $tot * 100) : 0;
            $wT  = $stats['rdv_total'] > 0 ? round($stats['rdv_termine']  / $tot * 100) : 0;
            $wA  = $stats['rdv_total'] > 0 ? round($stats['rdv_annule']   / $tot * 100) : 0;
        @endphp

        <div style="display:grid;grid-template-columns:1fr 280px;gap:16px;margin-bottom:20px;">

            {{-- SVG Trend Chart --}}
            <div style="background:#fff;border:1px solid #F1F5F9;border-radius:14px;padding:20px 24px;overflow:hidden;">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:20px;">
                    <div>
                        <p style="font-size:14px;font-weight:700;color:#0F172A;margin:0 0 3px;">Aperçu des consultations</p>
                        <p style="font-size:11px;color:#94A3B8;margin:0;">Répartition · {{ $stats['rdv_total'] }} rendez-vous au total</p>
                    </div>
                    <div style="display:flex;gap:16px;align-items:center;">
                        @foreach([['label'=>'À venir','color'=>'#0891B2'],['label'=>'Terminés','color'=>'#10B981'],['label'=>'Annulés','color'=>'#F59E0B']] as $lg)
                        <div style="display:flex;align-items:center;gap:5px;">
                            <span style="width:8px;height:8px;border-radius:50%;background:{{ $lg['color'] }};display:inline-block;"></span>
                            <span style="font-size:11px;color:#94A3B8;font-weight:500;">{{ $lg['label'] }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- SVG Wave Chart (decorative with real proportions) --}}
                <div style="position:relative;height:140px;">
                    <svg viewBox="0 0 600 140" preserveAspectRatio="none" style="width:100%;height:100%;">
                        <defs>
                            <linearGradient id="grad-blue" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#0891B2" stop-opacity="0.18"/>
                                <stop offset="100%" stop-color="#0891B2" stop-opacity="0"/>
                            </linearGradient>
                            <linearGradient id="grad-green" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#10B981" stop-opacity="0.18"/>
                                <stop offset="100%" stop-color="#10B981" stop-opacity="0"/>
                            </linearGradient>
                        </defs>

                        {{-- Grid lines --}}
                        @foreach([30,65,100,130] as $y)
                        <line x1="0" y1="{{ $y }}" x2="600" y2="{{ $y }}" stroke="#F1F5F9" stroke-width="1"/>
                        @endforeach

                        {{-- Planifiés wave (blue) --}}
                        <path d="M0,100 C60,90 120,60 180,50 C240,40 300,70 360,55 C420,42 480,30 540,38 L540,140 L0,140 Z"
                              fill="url(#grad-blue)" />
                        <path d="M0,100 C60,90 120,60 180,50 C240,40 300,70 360,55 C420,42 480,30 540,38"
                              fill="none" stroke="#0891B2" stroke-width="2" stroke-linecap="round"/>

                        {{-- Terminés wave (green) --}}
                        <path d="M0,120 C60,110 120,90 180,80 C240,68 300,95 360,82 C420,70 480,60 540,65 L540,140 L0,140 Z"
                              fill="url(#grad-green)" />
                        <path d="M0,120 C60,110 120,90 180,80 C240,68 300,95 360,82 C420,70 480,60 540,65"
                              fill="none" stroke="#10B981" stroke-width="2" stroke-linecap="round"/>

                        {{-- X-axis labels --}}
                        @foreach(['Jan','Fév','Mar','Avr','Mai','Juin'] as $i => $m)
                        <text x="{{ 30 + $i * 100 }}" y="138" font-size="9" fill="#CBD5E1" text-anchor="middle" font-family="Inter,sans-serif">{{ $m }}</text>
                        @endforeach
                    </svg>
                </div>

                {{-- Segmented bar + stats --}}
                <div style="margin-top:18px;padding-top:16px;border-top:1px solid #F8FAFC;">
                    <div style="display:flex;height:4px;border-radius:6px;overflow:hidden;background:#F1F5F9;gap:1px;margin-bottom:14px;">
                        @if($stats['rdv_planifie'] > 0)
                            <div style="width:{{ $wP }}%;background:#0891B2;border-radius:4px;"></div>
                        @endif
                        @if($stats['rdv_termine'] > 0)
                            <div style="width:{{ $wT }}%;background:#10B981;border-radius:4px;"></div>
                        @endif
                        @if($stats['rdv_annule'] > 0)
                            <div style="width:{{ $wA }}%;background:#F59E0B;border-radius:4px;"></div>
                        @endif
                    </div>
                    <div style="display:flex;gap:0;">
                        @foreach([
                            ['label'=>'À venir',  'val'=>$stats['rdv_planifie'], 'pct'=>$wP, 'color'=>'#0891B2'],
                            ['label'=>'Terminés', 'val'=>$stats['rdv_termine'],  'pct'=>$wT, 'color'=>'#10B981'],
                            ['label'=>'Annulés',  'val'=>$stats['rdv_annule'],   'pct'=>$wA, 'color'=>'#F59E0B'],
                        ] as $i => $s)
                        <div style="flex:1;{{ $i > 0 ? 'padding-left:20px;border-left:1px solid #F1F5F9;margin-left:20px;' : '' }}">
                            <div style="display:flex;align-items:center;gap:5px;margin-bottom:3px;">
                                <span style="width:6px;height:6px;border-radius:50%;background:{{ $s['color'] }};display:inline-block;flex-shrink:0;"></span>
                                <span style="font-size:11px;color:#94A3B8;font-weight:500;">{{ $s['label'] }}</span>
                            </div>
                            <div style="display:flex;align-items:baseline;gap:6px;">
                                <span style="font-size:20px;font-weight:800;color:#0F172A;letter-spacing:-.4px;line-height:1;">{{ $s['val'] }}</span>
                                <span style="font-size:10px;color:#CBD5E1;font-weight:500;">{{ $s['pct'] }}%</span>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Mini Calendar --}}
            @php
                $calMonth  = \Carbon\Carbon::now()->startOfMonth();
                $calStart  = $calMonth->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
                $calEnd    = $calMonth->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SUNDAY);
                $calDays   = [];
                $calCursor = $calStart->copy();
                while ($calCursor->lte($calEnd)) {
                    $calDays[] = $calCursor->copy();
                    $calCursor->addDay();
                }
                $calWeeks  = array_chunk($calDays, 7);
                $todayKey  = \Carbon\Carbon::today()->format('Y-m-d');
            @endphp
            <div style="background:#fff;border:1px solid #F1F5F9;border-radius:14px;padding:20px;display:flex;flex-direction:column;">
                <div style="margin-bottom:16px;">
                    <p style="font-size:14px;font-weight:700;color:#0F172A;margin:0 0 3px;">
                        {{ ucfirst(\Carbon\Carbon::now()->translatedFormat('F Y')) }}
                    </p>
                    <p style="font-size:11px;color:#94A3B8;margin:0;">Calendrier du mois</p>
                </div>

                {{-- Day headers --}}
                <div style="display:grid;grid-template-columns:repeat(7,1fr);text-align:center;margin-bottom:8px;">
                    @foreach(['L','M','M','J','V','S','D'] as $d)
                    <span style="font-size:10px;font-weight:700;color:#CBD5E1;">{{ $d }}</span>
                    @endforeach
                </div>

                {{-- Weeks --}}
                @foreach($calWeeks as $week)
                <div style="display:grid;grid-template-columns:repeat(7,1fr);text-align:center;margin-bottom:3px;">
                    @foreach($week as $day)
                    @php
                        $dKey       = $day->format('Y-m-d');
                        $isToday    = $dKey === $todayKey;
                        $isCurMonth = $day->month === $calMonth->month;
                    @endphp
                    <div style="
                        width:28px;height:28px;border-radius:50%;
                        display:flex;align-items:center;justify-content:center;
                        font-size:11px;font-weight:{{ $isToday ? '700' : '400' }};
                        margin:0 auto;
                        background:{{ $isToday ? '#0891B2' : 'transparent' }};
                        color:{{ $isToday ? '#fff' : ($isCurMonth ? '#374151' : '#D1D5DB') }};
                    ">{{ $day->day }}</div>
                    @endforeach
                </div>
                @endforeach

                <div style="margin-top:auto;padding-top:16px;border-top:1px solid #F8FAFC;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                        <span style="font-size:11px;font-weight:600;color:#64748B;">RDV ce mois</span>
                        <span style="font-size:16px;font-weight:800;color:#0F172A;">{{ $stats['rdv_total'] }}</span>
                    </div>
                    <div style="display:flex;gap:8px;">
                        <a href="{{ route('admin.rendezvous.index') }}"
                           style="flex:1;text-align:center;padding:8px;border-radius:8px;background:#D6E7EF;color:#0891B2;font-size:11px;font-weight:600;text-decoration:none;border:1px solid #B2D4E2;">
                            Voir tout
                        </a>
                        <a href="{{ route('admin.medecins.create') }}"
                           style="flex:1;text-align:center;padding:8px;border-radius:8px;background:#0891B2;color:#fff;font-size:11px;font-weight:600;text-decoration:none;">
                            + Médecin
                        </a>
                    </div>
                </div>
            </div>

        </div>

        {{-- ══════════════════════════════════════════════════════════════ --}}
        {{-- LAYER 3 — Appointments Table                                 --}}
        {{-- ══════════════════════════════════════════════════════════════ --}}
        <div style="background:#fff;border:1px solid #F1F5F9;border-radius:14px;overflow:hidden;">

            {{-- Table header --}}
            <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 24px;border-bottom:1px solid #F8FAFC;">
                <div>
                    <p style="font-size:14px;font-weight:700;color:#0F172A;margin:0 0 3px;">Prochains rendez-vous</p>
                    <p style="font-size:11px;color:#94A3B8;margin:0;">{{ $prochains->count() }} consultation{{ $prochains->count() > 1 ? 's' : '' }} planifiée{{ $prochains->count() > 1 ? 's' : '' }}</p>
                </div>
                <a href="{{ route('admin.rendezvous.index') }}"
                   style="display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:600;color:#0891B2;background:#D6E7EF;border:1px solid #B2D4E2;text-decoration:none;padding:7px 13px;border-radius:8px;transition:all .1s;"
                   onmouseover="this.style.background='#D6E7EF';"
                   onmouseout="this.style.background='#D6E7EF';">
                    Voir tous <i class="bi bi-arrow-right" style="font-size:9px;"></i>
                </a>
            </div>

            {{-- Column headers --}}
            <div style="display:grid;grid-template-columns:1fr 180px 120px 100px;padding:10px 24px;background:#FAFAFA;border-bottom:1px solid #F8FAFC;">
                <span style="font-size:10px;font-weight:700;color:#CBD5E1;text-transform:uppercase;letter-spacing:.08em;">Patient</span>
                <span style="font-size:10px;font-weight:700;color:#CBD5E1;text-transform:uppercase;letter-spacing:.08em;">Médecin</span>
                <span style="font-size:10px;font-weight:700;color:#CBD5E1;text-transform:uppercase;letter-spacing:.08em;">Date &amp; Heure</span>
                <span style="font-size:10px;font-weight:700;color:#CBD5E1;text-transform:uppercase;letter-spacing:.08em;">Statut</span>
            </div>

            @if($prochains->isEmpty())
                <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;padding:60px 20px;text-align:center;">
                    <div style="width:48px;height:48px;border-radius:12px;background:#D6E7EF;display:flex;align-items:center;justify-content:center;margin-bottom:12px;">
                        <i class="bi bi-calendar-x" style="font-size:20px;color:#B2D4E2;"></i>
                    </div>
                    <p style="font-size:13px;font-weight:600;color:#94A3B8;margin:0 0 4px;">Aucun rendez-vous à venir</p>
                    <p style="font-size:11px;color:#CBD5E1;margin:0;">Les prochaines consultations apparaîtront ici</p>
                </div>
            @else
                @foreach($prochains as $rdv)
                    @php
                        $pi     = strtoupper(substr($rdv->patient->prenom ?? '?', 0, 1) . substr($rdv->patient->nom ?? '', 0, 1));
                        $avBgs  = ['#EFF6FF','#F0FDF4','#FFF7ED','#FDF4FF','#D6E7EF','#ECFDF5'];
                        $avTxts = ['#1D4ED8','#15803D','#C2410C','#7E22CE','#0891B2','#065F46'];
                        $idx    = abs(crc32($pi)) % count($avBgs);

                        $badgeBg    = match($rdv->statut) { 'terminé' => '#DCFCE7', 'annulé' => '#FEF3C7', default => '#D6E7EF' };
                        $badgeColor = match($rdv->statut) { 'terminé' => '#15803D', 'annulé' => '#B45309', default => '#0891B2' };
                        $badgeDot   = match($rdv->statut) { 'terminé' => '#10B981', 'annulé' => '#F59E0B', default => '#0891B2' };
                        $badgeLabel = match($rdv->statut) { 'terminé' => 'Terminé', 'annulé' => 'Annulé', default => 'Planifié' };
                    @endphp
                    <div style="display:grid;grid-template-columns:1fr 180px 120px 100px;align-items:center;padding:13px 24px;border-bottom:1px solid #F8FAFC;transition:background .1s;"
                         onmouseover="this.style.background='#FAFCFF';"
                         onmouseout="this.style.background='transparent';">

                        {{-- Patient avatar + name --}}
                        <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                            <div style="width:34px;height:34px;border-radius:50%;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;background:{{ $avBgs[$idx] }};color:{{ $avTxts[$idx] }};border:2px solid #fff;box-shadow:0 0 0 1px {{ $avBgs[$idx] }};">{{ $pi }}</div>
                            <div style="min-width:0;">
                                <p style="font-size:13px;font-weight:600;color:#1E293B;margin:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $rdv->patient->prenom }} {{ $rdv->patient->nom }}</p>
                                @if($rdv->motif)
                                    <p style="font-size:10.5px;color:#94A3B8;margin:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ Str::limit($rdv->motif, 38) }}</p>
                                @endif
                            </div>
                        </div>

                        {{-- Doctor --}}
                        <div style="min-width:0;">
                            <p style="font-size:12px;font-weight:600;color:#475569;margin:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">Dr. {{ $rdv->medecin->nom ?? '—' }}</p>
                            <p style="font-size:10px;color:#94A3B8;margin:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $rdv->medecin->specialite ?? '' }}</p>
                        </div>

                        {{-- Date --}}
                        <div>
                            <p style="font-size:12px;font-weight:600;color:#334155;margin:0;">{{ $rdv->date->format('d/m/Y') }}</p>
                            <p style="font-size:10px;color:#94A3B8;margin:0;">{{ substr($rdv->heure, 0, 5) }}</p>
                        </div>

                        {{-- Status badge --}}
                        <div>
                            <span style="display:inline-flex;align-items:center;gap:5px;padding:4px 9px;border-radius:20px;font-size:11px;font-weight:600;background:{{ $badgeBg }};color:{{ $badgeColor }};">
                                <span style="width:6px;height:6px;border-radius:50%;background:{{ $badgeDot }};display:inline-block;flex-shrink:0;"></span>
                                {{ $badgeLabel }}
                            </span>
                        </div>

                    </div>
                @endforeach
            @endif

        </div>

    </div>
</x-app-layout>
