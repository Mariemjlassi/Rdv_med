<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Planning {{ $date->format('d/m/Y') }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            color: #1E293B;
            background: #fff;
            padding: 32px 36px;
        }

        /* ── Header ── */
        .header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            padding-bottom: 20px;
            border-bottom: 2px solid #0891B2;
            margin-bottom: 24px;
        }
        .logo-block {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .logo-icon {
            width: 36px;
            height: 36px;
            background: #0891B2;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            line-height: 36px;
        }
        .logo-text {
            font-size: 18px;
            font-weight: 800;
            color: #0F172A;
            letter-spacing: -0.4px;
        }
        .logo-sub {
            font-size: 10px;
            color: #64748B;
            margin-top: 1px;
        }
        .header-right {
            text-align: right;
        }
        .header-right .doc-title {
            font-size: 14px;
            font-weight: 700;
            color: #0891B2;
        }
        .header-right .doc-date {
            font-size: 11px;
            color: #475569;
            margin-top: 3px;
        }
        .header-right .doc-medecin {
            font-size: 10px;
            color: #94A3B8;
            margin-top: 2px;
        }

        /* ── Info bar ── */
        .info-bar {
            display: flex;
            gap: 16px;
            margin-bottom: 20px;
        }
        .info-card {
            flex: 1;
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            padding: 10px 14px;
        }
        .info-card .label {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #94A3B8;
            margin-bottom: 3px;
        }
        .info-card .value {
            font-size: 18px;
            font-weight: 800;
            color: #0F172A;
        }
        .info-card .value.teal { color: #0891B2; }
        .info-card .sub {
            font-size: 9px;
            color: #64748B;
            margin-top: 2px;
        }

        /* ── Table ── */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }
        thead tr {
            background: #0891B2;
        }
        thead th {
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            padding: 9px 12px;
            text-align: left;
        }
        tbody tr {
            border-bottom: 1px solid #F1F5F9;
        }
        tbody tr:last-child {
            border-bottom: none;
        }
        tbody tr:nth-child(even) {
            background: #F8FAFC;
        }
        tbody td {
            padding: 10px 12px;
            vertical-align: middle;
            font-size: 11px;
            color: #334155;
        }

        /* ── Time cell ── */
        .time-cell {
            font-weight: 700;
            color: #0891B2;
            white-space: nowrap;
            font-size: 12px;
        }

        /* ── Patient cell ── */
        .patient-name {
            font-weight: 600;
            color: #0F172A;
        }

        /* ── Status badge ── */
        .badge {
            display: inline-block;
            padding: 2px 9px;
            border-radius: 20px;
            font-size: 9.5px;
            font-weight: 700;
        }
        .badge-planifie  { background: #D6E7EF; color: #0891B2; }
        .badge-termine   { background: #DCFCE7; color: #16A34A; }
        .badge-annule    { background: #FEE2E2; color: #DC2626; }
        .badge-urgent    { background: #FEF3C7; color: #D97706; }

        /* ── Urgence indicator ── */
        .urgence-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 4px;
        }
        .dot-critique { background: #DC2626; }
        .dot-urgent   { background: #F59E0B; }

        /* ── Empty state ── */
        .empty {
            text-align: center;
            padding: 40px 0;
            color: #94A3B8;
            font-size: 12px;
        }

        /* ── Footer ── */
        .footer {
            margin-top: 28px;
            padding-top: 14px;
            border-top: 1px solid #E2E8F0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 9px;
            color: #94A3B8;
        }
    </style>
</head>
<body>

    {{-- ── Header ── --}}
    <div class="header">
        <div class="logo-block">
            <div class="logo-icon">V</div>
            <div>
                <div class="logo-text">VitalHealth</div>
                <div class="logo-sub">Plateforme médicale</div>
            </div>
        </div>
        <div class="header-right">
            <div class="doc-title">Planning du jour</div>
            <div class="doc-date">{{ ucfirst($date->translatedFormat('l d F Y')) }}</div>
            @if($medecin)
            <div class="doc-medecin">
                Dr {{ $medecin->prenom }} {{ $medecin->nom }}
                @if($medecin->specialite) · {{ $medecin->specialite }}@endif
            </div>
            @endif
        </div>
    </div>

    {{-- ── Info bar ── --}}
    @php
        $total     = $rdvs->count();
        $planifie  = $rdvs->where('statut', 'planifié')->count();
        $termine   = $rdvs->where('statut', 'terminé')->count();
        $annule    = $rdvs->where('statut', 'annulé')->count();
        $urgents   = $rdvs->where('statut', 'planifié')->filter(fn($r) => ($r->urgence_score ?? 0) >= 4)->count();
    @endphp
    <div class="info-bar">
        <div class="info-card">
            <div class="label">Total</div>
            <div class="value">{{ $total }}</div>
            <div class="sub">rendez-vous</div>
        </div>
        <div class="info-card">
            <div class="label">Planifiés</div>
            <div class="value teal">{{ $planifie }}</div>
            <div class="sub">à venir</div>
        </div>
        <div class="info-card">
            <div class="label">Terminés</div>
            <div class="value">{{ $termine }}</div>
            <div class="sub">aujourd'hui</div>
        </div>
        <div class="info-card">
            <div class="label">Annulés</div>
            <div class="value">{{ $annule }}</div>
            <div class="sub">ce jour</div>
        </div>
        <div class="info-card">
            <div class="label">Urgences</div>
            <div class="value" style="color:{{ $urgents > 0 ? '#DC2626' : '#0F172A' }}">{{ $urgents }}</div>
            <div class="sub">score ≥ 4</div>
        </div>
    </div>

    {{-- ── Table ── --}}
    @if($rdvs->isEmpty())
        <div class="empty">Aucun rendez-vous prévu pour ce jour.</div>
    @else
    <table>
        <thead>
            <tr>
                <th style="width:80px;">Heure</th>
                <th>Patient</th>
                <th>Motif</th>
                <th style="width:100px;">Statut</th>
                <th style="width:70px; text-align:center;">Urgence</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rdvs as $rdv)
            @php
                $score = $rdv->urgence_score ?? 0;
                $patientNom = optional($rdv->patient)->nom ?? '—';
                $patientPrenom = optional($rdv->patient)->prenom ?? '';
            @endphp
            <tr>
                <td class="time-cell">{{ substr((string) $rdv->heure, 0, 5) }}</td>
                <td>
                    <div class="patient-name">{{ $patientPrenom }} {{ $patientNom }}</div>
                </td>
                <td style="color:#475569;">{{ $rdv->motif ?? '—' }}</td>
                <td>
                    @if($rdv->statut === 'planifié')
                        <span class="badge badge-planifie">Planifié</span>
                    @elseif($rdv->statut === 'terminé')
                        <span class="badge badge-termine">Terminé</span>
                    @elseif($rdv->statut === 'annulé')
                        <span class="badge badge-annule">Annulé</span>
                    @else
                        <span class="badge" style="background:#F1F5F9;color:#475569;">{{ ucfirst($rdv->statut) }}</span>
                    @endif
                </td>
                <td style="text-align:center;">
                    @if($score >= 5)
                        <span class="urgence-dot dot-critique"></span><span style="font-size:9.5px;font-weight:700;color:#DC2626;">Critique</span>
                    @elseif($score >= 4)
                        <span class="urgence-dot dot-urgent"></span><span style="font-size:9.5px;font-weight:700;color:#D97706;">Urgent</span>
                    @else
                        <span style="color:#CBD5E1;">—</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    {{-- ── Footer ── --}}
    <div class="footer">
        <span>Généré le {{ now()->translatedFormat('d F Y à H:i') }} · VitalHealth</span>
        <span>Document confidentiel — Usage médical uniquement</span>
    </div>

</body>
</html>
