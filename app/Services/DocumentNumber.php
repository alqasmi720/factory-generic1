<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class DocumentNumber
{
    public function next(string $series,string $prefix): string
    {
        $year=(int)now()->year; DB::table('document_sequences')->insertOrIgnore(['series'=>$series,'year'=>$year,'last_value'=>0,'created_at'=>now(),'updated_at'=>now()]);
        $row=DB::table('document_sequences')->where('series',$series)->where('year',$year)->lockForUpdate()->first(); $next=$row->last_value+1;
        DB::table('document_sequences')->where('id',$row->id)->update(['last_value'=>$next,'updated_at'=>now()]);
        if ($series !== 'order') return sprintf('%s-%d-%06d',$prefix,$year,$next);

        $settings=app(CompanySettings::class)->all();
        $invoicePrefix=trim((string)($settings['invoice_number_prefix'] ?: $prefix));
        $format=trim((string)($settings['invoice_number_format'] ?: '{PREFIX}-{YYYY}-{NUMBER}'));
        $number=str_pad((string)$next,6,'0',STR_PAD_LEFT);
        $formatted=str_replace(
            ['{PREFIX}','{YYYY}','{YY}','{NUMBER}','{######}'],
            [$invoicePrefix,(string)$year,substr((string)$year,-2),$number,$number],
            $format
        );
        return $formatted ?: sprintf('%s-%d-%06d',$invoicePrefix,$year,$next);
    }
}
