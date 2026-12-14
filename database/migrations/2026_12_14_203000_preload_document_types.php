<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $types = [
            'Supplier quotation' => 'Supplier pricing and specifications for a requisition.',
            'Furniture specifications' => 'Detailed furniture dimensions, materials and other requirements.',
            'Purchase requisition' => 'Internal request to initiate a purchase.',
            'Purchase order' => 'Order issued to a supplier for goods or services.',
            'Delivery note' => 'Record of goods delivered by a supplier.',
            'Invoice' => 'Supplier request for payment.',
            'Receipt' => 'Evidence of payment.',
            'Title deed' => 'Evidence of registered ownership of land or property.',
            'Offer letter' => 'Offer for the acquisition, lease or disposal of property.',
            'Sale agreement' => 'Agreement setting out the terms of a property sale.',
            'Valuation report' => 'Assessment of the value of property or assets.',
            'Site plan' => 'Drawing showing property boundaries and the site layout.',
            'Lease agreement' => 'Agreement between a landlord and tenant for use of a property.',
            'Tenant application' => 'Application to occupy or lease a property.',
            'Identification document' => 'Document used to verify the identity of an applicant.',
            'Inspection report' => 'Findings from an inspection of property or assets.',
            'Handover report' => 'Record of the condition and transfer of property or assets.',
            'Insurance certificate' => 'Evidence of insurance coverage.',
            'Approval document' => 'Record of an approval or authorisation.',
            'Supporting document' => 'Additional evidence supporting a system record.',
        ];

        $timestamp = now();

        foreach ($types as $name => $description) {
            $table = DB::table('document_types');

            if ($table->whereRaw('LOWER(name) = ?', [strtolower($name)])->exists()) {
                continue;
            }

            DB::table('document_types')->insert([
                'name' => $name,
                'description' => $description,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }
    }

    public function down(): void
    {
        // Keep document types: application records may already reference them.
    }
};
