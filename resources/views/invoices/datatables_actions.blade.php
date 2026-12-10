{!! Form::open(['route' => ['invoices.destroy', encrypt($id)], 'method' => 'delete']) !!}
<div class='btn-group'>
    <a href="{{ route('invoice.print', ['id' => encrypt($id), 'function' => 'view'] ) }}" class='btn btn-ghost-primary' target="_blank">
       <i class="fa fa-print"></i>
    </a>
    <a href="{{ route('invoices.show', encrypt($id)) }}" class='btn btn-ghost-success'>
       <i class="fa fa-eye"></i>
    </a>
    @if(!empty($whatsapp))
    {{-- Opens the customer's WhatsApp chat with the invoice message typed in,
         and downloads the invoice PDF to drop into the chat (WhatsApp does
         not let a website attach the file itself). --}}
    <a href="{{ $whatsapp }}" class='btn btn-ghost-success' target="_blank" rel="noopener"
       title="WhatsApp the customer (the invoice PDF downloads to attach)"
       onclick="var d=document.createElement('a');d.href='{{ route('invoice.print', ['id' => encrypt($id), 'function' => 'download']) }}';d.download='';document.body.appendChild(d);d.click();d.remove();">
       <i class="fa fa-whatsapp" style="color: #25D366; font-size: 1.15em;"></i>
    </a>
    @else
    {{-- No phone number on the customer: open WhatsApp Web. --}}
    <a href="https://web.whatsapp.com/" class='btn btn-ghost-success' target="_blank" rel="noopener" title="Open WhatsApp Web (no phone number on this customer)">
       <i class="fa fa-whatsapp" style="color: #25D366; font-size: 1.15em;"></i>
    </a>
    @endif
    @if(!in_array($sync_status ?? 0, [\App\Models\Invoice::SYNC_SYNCING, \App\Models\Invoice::SYNC_SYNCED]))
   <a href="{{ route('invoices.edit', encrypt($id)) }}" class='btn btn-ghost-info'>
       <i class="fa fa-edit"></i>
    </a>
      @noeinvoice
    {!! Form::button('<i class="fa fa-trash"></i>', [
        'type' => 'submit',
        'class' => 'btn btn-ghost-danger',
        'onclick' => "return confirm('".trans('invoices.are_you_sure_to_delete_the_invoice')."')"
    ]) !!}
    @endnoeinvoice
    @endif
</div>
{!! Form::close() !!}
