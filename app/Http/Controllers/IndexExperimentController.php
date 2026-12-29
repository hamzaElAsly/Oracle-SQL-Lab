<?php

namespace App\Http\Controllers;

use App\Services\IndexExperiment;
use Illuminate\Http\Request;
use Throwable;

class IndexExperimentController extends Controller
{
    public function __invoke(Request $request, IndexExperiment $experiment)
    {
        $scenarios = [
            'client' => ['key'=>'client','label'=>'A · Client','fields'=>['client'],'description'=>'Égalité très sélective par identifiant client.','candidate'=>['name'=>'IDX_CMD_CLIENT','columns'=>['ID_CLIENT']]],
            'produit' => ['key'=>'produit','label'=>'B · Produit','fields'=>['produit'],'description'=>'Égalité par produit ; comparer le volume réellement retourné.','candidate'=>['name'=>'IDX_CMD_PRODUIT','columns'=>['ID_PRODUIT']]],
            'date' => ['key'=>'date','label'=>'C · Date','fields'=>['jour'],'description'=>'Intervalle journée avec borne supérieure exclusive.','candidate'=>['name'=>'IDX_CMD_DATE','columns'=>['DATE_COMMANDE']]],
            'statut' => ['key'=>'statut','label'=>'D · Statut','fields'=>['statut'],'description'=>'Faible sélectivité possible ; un scan complet peut être approprié.','candidate'=>null],
            'client_date' => ['key'=>'client_date','label'=>'E · Client + date','fields'=>['client','jour'],'description'=>'Égalité client suivie d’un intervalle sur la date.','candidate'=>['name'=>'IDX_CMD_CLIENT_DATE','columns'=>['ID_CLIENT','DATE_COMMANDE']]],
            'produit_date' => ['key'=>'produit_date','label'=>'F · Produit + date','fields'=>['produit','jour'],'description'=>'Égalité produit suivie d’un intervalle sur la date.','candidate'=>['name'=>'IDX_CMD_PRODUIT_DATE','columns'=>['ID_PRODUIT','DATE_COMMANDE']]],
        ];
        $request->validate(['scenario'=>'nullable|in:'.implode(',',array_keys($scenarios)),'action'=>'nullable|in:analyze,reference,verify,after,restart','client'=>'nullable|integer|min:1','produit'=>'nullable|integer|min:1','jour'=>'nullable|date_format:Y-m-d','statut'=>'nullable|string|max:40']);
        $key=$request->query('scenario','client'); $scenario=$scenarios[$key]; $action=$request->query('action');
        $filters=array_intersect_key($request->only(['client','produit','jour','statut']),array_flip($scenario['fields']));
        $missing=array_filter($scenario['fields'],fn($field)=>!isset($filters[$field])||$filters[$field]==='');
        $indexState=null; $experimentKey=sha1($key.'|'.json_encode($filters)); $sessionKey='dba.index_experiments.'.$experimentKey;
        if($action==='restart') $request->session()->forget($sessionKey);
        $saved=$request->session()->get($sessionKey); $result=null; $error=null;
        try { $indexState=$experiment->indexState($scenario); } catch(Throwable $e){ report($e); $error='Lecture du catalogue d’index indisponible. Vérifiez SELECT sur USER_INDEXES et USER_IND_COLUMNS.'; }
        if($action && $action!=='restart') {
            if($missing) $error='Renseignez les filtres requis : '.implode(', ',$missing).'.';
            elseif(!$error) try {
                if($action==='verify') $result=['verification'=>true];
                elseif($action==='reference') {
                    if($indexState['state']==='present') $error='Référence avant index indisponible : un index candidat valide existe déjà.';
                    else { $saved=['scenario'=>$key,'filters'=>$filters,'reference'=>$experiment->measure($scenario,$filters),'index_reference'=>$indexState]; $request->session()->put($sessionKey,$saved); }
                } elseif($action==='after') {
                    if($indexState['state']!=='present') $error='Index candidat absent ou invalide. Exécutez le script manuellement dans SQL Developer, puis vérifiez sa présence.';
                    elseif(!$saved) $error='Référence avant index indisponible : aucune mesure de référence enregistrée pour ces paramètres.';
                    else { $after=$experiment->measure($scenario,$filters); $before=$saved['reference']; $result=['before'=>$before,'after'=>$after,'equal'=>$before['count']===$after['count']&&$before['ids']===$after['ids'],'gain'=>$before['median_ms']>=0.01?round(($before['median_ms']-$after['median_ms'])/$before['median_ms']*100,2):null]; $saved['after']=$after; $saved['comparison']=$result; $request->session()->put($sessionKey,$saved); }
                } elseif($action==='analyze' && $indexState['state']==='present'&&!$saved) $error='Référence avant index indisponible.';
            } catch(Throwable $e){report($e);$error='Mesure Oracle impossible. Vérifiez la connexion, les colonnes et les privilèges V_$SQL / DBMS_XPLAN.';}
        }
        $saved=$request->session()->get($sessionKey); $reference=$saved['reference']??null; $comparison=$saved['comparison']??null;
        return view('benchmark',compact('scenarios',
    'scenario',
    'key',
    'filters',
    'missing',
    'indexState',
    'saved',
    'reference',
    'comparison',
    'error',
    'action',
    'result'));
    }
}
