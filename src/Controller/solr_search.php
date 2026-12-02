<?php

namespace Drupal\search_api_attachments\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Class ContentManager.
 *
 * @package Drupal\insights_rssfeed\Controller
 */
class Solr_search extends ControllerBase {
    /**
     * this function is used for rssfeed rendering data.
     */

    /**
     * {@inheritdoc}
     */
    public function solrdata() {
      
       

        $settings = \Drupal\Core\Site\Settings::get('scms_solr_config');

        $config = array(
            'adapter' => 'Solarium\Core\Client\Adapter\Guzzle',
            'endpoint' => array(
                'localhost' => $settings
            )
        );
        $client = new \Solarium\Client($config);
        $query = $client->createSelect();
        $returned_fields = array(
            'id',
            'ss_title',
            'ss_type',
            'its_uid',
            'its_taxonomy_vocabulary_3'
        );

        $query->setFields(array_unique($returned_fields));
        $ss_upload = \Drupal::request()->query->get('ss_upload');
        $conteny_type = \Drupal::entityTypeManager()
                  ->getStorage('node_type')
                  ->loadMultiple();

                  unset($conteny_type['webform']);
                  unset($conteny_type['event']);
                  unset($conteny_type['jmol']);
                  unset($conteny_type['poll']);
                  unset($conteny_type['story']);

                    $options = [];
                    foreach ($conteny_type as $node_type) {
                      $options[] = array(
                                          'id' => $node_type->id(),
                                          'name' => $node_type->label()
                                         );
                    }



                  $vid = 'vocabulary_3';
                    $terms =\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree($vid);
                    foreach ($terms as $term) {
                     $term_data[] = array(
                      'id' => $term->tid,
                      'name' => $term->name
                     );
                    }

        if($ss_upload == null){
            $report_count == 0;
        }else{


        $page = \Drupal::request()->query->get('page'); 
        $type = \Drupal::request()->query->get('type'); 
        $sub = \Drupal::request()->query->get('sub'); 
        if(isset($page) && $page > 0){
            $npage = $page - 1;
        }else{
            $npage = 0;
        }
        $startRows = $page * 10;

        if($ss_upload != null){
        $fq[] = '(tm_X3b_en_saa_upload:'.$ss_upload.' OR tm_X3b_und_saa_upload:'.$ss_upload.')'; 
        $fq[] = 'ss_search_api_datasource:"entity:node"';
        }
        if($type != null){
        $fq[] = 'ss_type:'.$type.'';
        
        }
        if($sub != null){
        $fq[] = 'its_taxonomy_vocabulary_3:'.$sub.'';
        
        }

        $query->addParam('fq', $fq); 

        $query->setStart($startRows)->setRows(10);


        $result_set = $client->select($query);
        $resultData = $result_set->getData();
        //dump($resultData);

         $result = $resultData['response']['docs'];
         $report_count = $resultData['response']['numFound'];
         $allPager = ceil($report_count/10);
         foreach($result as $key => $res){
            $explodeArray = explode('/', $res['id']);
            $title = $res['ss_title'];
            if($explodeArray[1] != null){
                $explodeNode = explode(':', $explodeArray[1]);
            }
             $stype = $res['ss_type'];
             $nid = $explodeNode[0];
             $node = \Drupal::EntityTypeManager()->getStorage('node')->load($nid);
             $termload = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($res['its_taxonomy_vocabulary_3']);
             if ($termload) {
                $label = $termload->label();
             }
             $user = \Drupal\user\Entity\User::load($res['its_uid']);
             $resultArray[$key]['title'] = $title;
             $resultArray[$key]['desc'] = $node->hasField('field_description') ? $node->get('field_description')->value : '';
             $resultArray[$key]['user'] = $user->getDisplayName();
             $resultArray[$key]['type'] = $node->type->entity->label();
             $resultArray[$key]['nid'] = $nid;
             $resultArray[$key]['uid'] = $res['its_uid'];
             $resultArray[$key]['disc'] = $label;
         }
     }
         return [
                    '#cache' => array('max-age' => 0),
                    '#theme' => 'searchApi',
                    '#report' => $resultArray,
                    '#query' => $ss_upload,
                    '#rcount' => $report_count,
                    '#allpager' => $allPager,
                    '#page' => $page,
                    '#type' => $type,
                    '#sub' => $sub,
                    '#conteny_type' => $options,
                    '#term' => $term_data


                ];
    }


    }
