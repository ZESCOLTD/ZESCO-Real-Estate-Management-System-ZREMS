@php($row = "$quotation-$item")
<tr data-furniture-item>
    <th scope="row" id="furniture-row-{{ $row }}">
        <span class="sr-only">{{ $ui->label('Item') }} </span><span data-furniture-number data-display-case-exact>{{ $item }}</span>
    </th>
    <td>
        <select id="furniture-type-{{ $row }}" class="custom-select" required data-furniture-type
                aria-labelledby="furniture-column-type-{{ $quotation }} furniture-row-{{ $row }}"
                aria-describedby="furniture-specification-hint furniture-type-error-{{ $row }}">
            <option value="">{{ $ui->label('Select furniture type') }}</option>
            @foreach ([
                'Seating' => [
                    'Task chair', 'Executive chair', 'Ergonomic chair', 'Drafting chair',
                    'Visitor chair', 'Conference chair', 'Stacking chair', 'Folding chair',
                    'Stool', 'Bench', 'Armchair', 'Sofa', 'Ottoman', 'Modular seating',
                ],
                'Desks and workstations' => [
                    'Office desk', 'Executive desk', 'Corner desk', 'Sit-stand desk',
                    'Shared workstation', 'Cubicle workstation', 'Reception desk', 'Credenza',
                ],
                'Tables' => [
                    'Conference table', 'Meeting table', 'Training table', 'Folding table',
                    'Breakroom table', 'Coffee table', 'Side table',
                ],
                'Storage and shelving' => [
                    'Vertical filing cabinet', 'Lateral filing cabinet', 'Storage cabinet',
                    'Mobile pedestal', 'Bookcase', 'Open shelving unit', 'Display cabinet',
                    'Locker', 'Wardrobe', 'Printer stand',
                ],
                'Dividers and accessories' => [
                    'Office partition', 'Desk privacy screen', 'Coat rack', 'Whiteboard',
                    'Notice board', 'Lectern', 'Footrest',
                ],
            ] as $group => $types)
                <optgroup label="{{ $ui->label($group) }}">
                    @foreach ($types as $type)
                        <option value="{{ \Illuminate\Support\Str::slug($type) }}">{{ $ui->label($type) }}</option>
                    @endforeach
                </optgroup>
            @endforeach
            <option value="other">{{ $ui->label('Other (specify in details)') }}</option>
        </select>
        <small id="furniture-type-error-{{ $row }}" class="text-danger" data-select-error hidden></small>
    </td>
    <td>
        <textarea id="furniture-specification-{{ $row }}" class="form-control" rows="2" required
                  aria-labelledby="furniture-column-specification-{{ $quotation }} furniture-row-{{ $row }}"
                  aria-describedby="furniture-specification-hint"
        placeholder="Include Dimensions, Material, Finish and Colour Where Applicable."></textarea>
    </td>
    <td>
        <input id="furniture-quantity-{{ $row }}" class="form-control" type="number" min="1" step="1" required data-furniture-quantity
               aria-labelledby="furniture-column-quantity-{{ $quotation }} furniture-row-{{ $row }}">
    </td>
    <td>
        <input id="furniture-price-{{ $row }}" class="form-control" type="number" min="0" step="0.01" data-furniture-price
               aria-labelledby="furniture-column-price-{{ $quotation }} furniture-row-{{ $row }}">
    </td>
    <td>
        <input id="furniture-amount-{{ $row }}" class="form-control" type="text" readonly data-furniture-amount
               aria-labelledby="furniture-column-amount-{{ $quotation }} furniture-row-{{ $row }}">
    </td>
    <td>
        <button class="btn app-register__button" type="button" data-furniture-remove hidden
                aria-labelledby="furniture-remove-{{ $row }} furniture-row-{{ $row }}">
            <i class="fas fa-times" aria-hidden="true"></i>
            <span class="sr-only" id="furniture-remove-{{ $row }}">{{ $ui->label('Remove') }}</span>
        </button>
    </td>
</tr>
