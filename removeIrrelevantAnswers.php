<?php

/**
 * Add an attribute for multiple choice questions too remove irrelevant answers
 *
 * @author Jurgen Doll
 * @copyright 2024-2026
 * @license GPL
 * @version 2.0.0
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 */

class removeIrrelevantAnswers extends PluginBase
{
    protected static $name = "removeIrrelevantAnswers";
    protected static $description = "Allow to remove irrelevant subquestions directly";

    public function init()
    {
        $this->subscribe( "beforeActivate" );
        $this->subscribe( "beforeQuestionRender", "removeIrrelevantAnswersInList" );
        $this->subscribe( "newQuestionAttributes" );
    }

    public function beforeActivate()
    {
        if ( ! $this->getEvent() ) throw new CHttpException(403);

        $domDocumentPlugin = Plugin::model()->find( "name=:name", array( ":name" => "toolsDomDocument" ) );
        
        if ( ! $domDocumentPlugin )
        {
            $this->getEvent()->set( "message", gT("You must install the toolsDomDocument plugin") );
            // https://gitlab.com/SondagesPro/coreAndTools/toolsDomDocument
            $this->getEvent()->set( "success", false );
        }
        elseif ( ! $domDocumentPlugin->active )
        {
            $this->getEvent()->set( "message", gT("You must activate the toolsDomDocument plugin") );
            $this->getEvent()->set( "success", false );
        }
    }

    /**
     * Add a new removeIrrelevantAnswers attribute to certain question types.
     */
    public function newQuestionAttributes()
    {
        $oEvent = $this->getEvent();

        if ( $oEvent ) $oEvent->append( "questionAttributes", array
        (
            "removeIrrelevantAnswers" => array
            (
                "types" => "MPQ",
                "category" => gT('Logic'),
                "sortorder" => 5,
                "inputtype" => "switch",
                "default" => "0",
                "help" => "If a subquestion's relevance equation is false then it'll be removed instead of hidden or disabled. (Plugin)",
                "caption" => "Remove Irrelevant Answers"
            )
        ));
    }

    /**
     * Using beforeQuestionRender event to remove irrelevant subquestions
     */
    public function removeIrrelevantAnswersInList()
    {
        $oEvent = $this->getEvent();

        if ( ! $oEvent || ! in_array( $oEvent->get("type"), array("M","P","Q") ) ) return;

        $aAttributes = QuestionAttribute::model()->getQuestionAttributes( $oEvent->get("qid") );

        if ( empty( $aAttributes["removeIrrelevantAnswers"] ) ) return;

        // With deletenonvalues off LimeSurvey keeps irrelevant answers, but the comment of a removed
        // type P row would be lost (tested with 7.16.0), so in that case leave those rows hidden.
        if ( $oEvent->get("type") == "P" && ! App()->getConfig("deletenonvalues") ) return;

        $aRowIds = $this->getIrrelevantRowIds( $oEvent->get("surveyId"), $oEvent->get("qid") );

        if ( ! $aRowIds ) return;

        // Convert HTML string fragment to HTML Document
        $dom = new \toolsDomDocument\SmartDOMDocument();
        $dom->preserveWhiteSpace = false;
        $dom->loadPartialHTML( $oEvent->get("answers") );
        $xpath = new DOMXpath( $dom );
        $changed = false;

        foreach ( $aRowIds as $sRowId )
        {
            foreach ( $xpath->query("//li[@id='" . $sRowId . "']") as $item )
            {
                $item->parentNode->removeChild( $item );
                $changed = true;
            }
        }

        // Converting HTML Document back to string fragment
        if ( $changed ) $oEvent->set( "answers", $dom->saveHTMLExact() );
    }

    /**
     * Get the HTML ids of the subquestion rows that are irrelevant and will stay so while the current page is shown.
     *
     * The rows of types P and Q aren't marked as irrelevant in the HTML, so ask the ExpressionManager instead.
     * Rows whose relevance depends on an answer on the current page are skipped, because once removed
     * they couldn't be shown again when that answer changes.
     */
    private function getIrrelevantRowIds( $iSurveyId, $iQid )
    {
        // Same restriction as QuestionBaseRenderer::isRowStaticallyHidden(): without it answers of removed rows are lost
        if ( App()->getConfig("emcache_cache_qanda") ) return array();

        $oSession = \LimeSurvey\Models\Services\SurveySessionState::forSurvey( (int) $iSurveyId );
        $aFields = array( "Q" . $iQid . "_Cother" );
        $aRowIds = array();

        foreach ( Question::model()->findAllByAttributes( array( "parent_qid" => $iQid ) ) as $oSubquestion )
        {
            $aFields[] = "Q" . $iQid . "_S" . $oSubquestion->qid;
        }

        foreach ( $aFields as $sField )
        {
            if ( ! $oSession->getRelevance( $sField, true ) && LimeExpressionManager::isSubQuestionRelevanceStatic( $iQid, $sField ) )
            {
                $aRowIds[] = "javatbd" . $sField;
            }
        }

        return $aRowIds;
    }

}
