<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SkyLink — Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.socket.io/4.7.5/socket.io.min.js"></script>
    <style>
        .badge-status {
            font-size: .75rem
        }

        .text-monospace {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        }
    </style>
</head>

<body class="bg-light">
    <div class="container py-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h1 class="h3 m-0">SkyLink — Realtime Dashboard</h1>
            <span id="ws-status" class="badge text-bg-secondary">Conectando…</span>
        </div>

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <strong>Reservas recientes</strong>
                        <small class="text-muted">Auto-live por WebSocket</small>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0" id="tbl-reservations">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">ID</th>
                                    <th>Vuelo</th>
                                    <th>Salida</th>
                                    <th>Estado</th>
                                    <th class="text-end"># Pax</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-reservations">
                                @foreach($reservations as $r)
                                <tr data-id="{{ $r->id }}">
                                    <td class="text-monospace">{{ $r->id }}</td>
                                    <td>{{ $r->flight_number }}</td>
                                    <td>{{ \Illuminate\Support\Carbon::parse($r->departure_time)->format('Y-m-d H:i') }}
                                    </td>
                                    <td>{!! view('partials.status-badge',[ 'status'=>$r->status ]) !!}</td>
                                    <td class="text-end">{{ $r->passengers_count }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-sm mb-3">
                    <div class="card-header"><strong>Detalle</strong></div>
                    <div class="card-body" id="detail-box">
                        <div class="text-muted">Seleccioná una reserva para ver pasajeros.</div>
                    </div>
                </div>
                <div class="card shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <strong>Notificaciones</strong>
                        <button class="btn btn-sm btn-outline-secondary" id="btn-clear">Limpiar</button>
                    </div>
                    <div class="card-body p-2" style="max-height:300px; overflow:auto" id="notif-box"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const WS_URL = @json($wsUrl);
    const socket = io(WS_URL);
    const wsBadge = document.getElementById('ws-status');
    const tbody   = document.getElementById('tbody-reservations');
    const detail  = document.getElementById('detail-box');
    const notif   = document.getElementById('notif-box');

    const rows = new Map();
    document.querySelectorAll('#tbody-reservations tr').forEach(tr=>rows.set(tr.dataset.id, tr));

    function statusBadge(s){
      const map = { PENDING:'text-bg-secondary', CONFIRMED:'text-bg-success', CANCELLED:'text-bg-danger', CHECKED_IN:'text-bg-info' };
      const cls=map[s]||'text-bg-secondary';
      return `<span class="badge ${cls} badge-status">${s}</span>`;
    }

    function upsertRow(data){
      let tr = rows.get(data.id);
      const paxCount = Array.isArray(data.passengers) ? data.passengers.length : (data.passengers_count ?? '-');
      const dep = (data.departure_time||'').replace('T',' ').replace('Z','');
      if(!tr){
        tr = document.createElement('tr');
        tr.dataset.id = data.id;
        tbody.prepend(tr);
        rows.set(data.id,tr);
        tr.addEventListener('click', ()=>renderDetail(data.id));
      }
      tr.innerHTML = `
        <td class="text-monospace">${data.id}</td>
        <td>${data.flight_number||'-'}</td>
        <td>${dep}</td>
        <td>${statusBadge(data.status)}</td>
        <td class="text-end">${paxCount}</td>`;
    }

    async function renderDetail(id){
      detail.innerHTML = `<div class="small text-muted">Cargando…</div>`;
      const r = await fetch(`/api/dashboard/reservations/${id}`).then(r=>r.json());
      detail.innerHTML = `
        <div class="mb-2"><strong>Reserva:</strong> <span class="text-monospace">${r.id}</span></div>
        <div class="mb-2"><strong>Vuelo:</strong> ${r.flight_number} • <strong>Salida:</strong> ${r.departure_time}</div>
        <div class="mb-2"><strong>Estado:</strong> ${statusBadge(r.status)}</div>
        <div class="mb-2"><strong>Pasajeros (${r.passengers.length}):</strong></div>
        <ul class="list-group list-group-flush">
          ${r.passengers.map(p=>`<li class="list-group-item">${p.first_name} ${p.last_name} <small class="text-muted">${p.document_number||''}</small></li>`).join('')}
        </ul>`;
    }

    function pushNotif(text){
      const div=document.createElement('div');
      div.className='small border-bottom py-1';
      div.textContent=text;
      notif.prepend(div);
    }

    socket.on('connect', ()=>{ wsBadge.className='badge text-bg-success'; wsBadge.textContent='Conectado';});
    socket.on('disconnect', ()=>{ wsBadge.className='badge text-bg-danger'; wsBadge.textContent='Desconectado';});

    socket.on('dashboard', (msg)=>{
      if(!msg||!msg.event) return;
      if(msg.event==='reservation.created' || msg.event==='reservation.updated'){
        upsertRow(msg.data);
        pushNotif(`${msg.event} → ${msg.data.id} (${msg.data.status||'PENDING'})`);
      }
    });

    document.getElementById('btn-clear').addEventListener('click', ()=> notif.innerHTML='');

    tbody.addEventListener('click', (e)=>{
      const tr = e.target.closest('tr');
      if(tr) renderDetail(tr.dataset.id);
    });
    </script>
</body>

</html>