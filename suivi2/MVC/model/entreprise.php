<?php

   class user{
      private $id;
      private  $nom;
      private  $email;
      private  $adresse;
      private  $tel;
      
      
      function __construct($id,$nom,$email,$adresse,$tel){
        $this->id=$id;
         $this->nom=$nom;
         $this->email=$email;
         $this->adresse=$adresse;
         $this->tel=$tel;
      }
      
      public function getId()
      {
          return $this->id;
      }
      public function getNom()
      {
          return $this->nom;
      }
      public function getEmail()
      {
          return $this->email;
      }
      public function getAdresse()
      {
          return $this->adresse;
      }   
           
      
   }
   
      
?>